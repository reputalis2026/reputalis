<?php

namespace App\Support\SectorComparison;

use App\Models\SectorListing;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

class SectorListingImporter
{
    /**
     * Añade un Excel al sector. No borra los que ya estaban.
     */
    public function addListing(string $sector, string $path, string $filename): SectorListing
    {
        $rows = $this->readRows($path);
        $period = Carbon::now('Europe/Madrid')->startOfMonth()->toDateString();

        return DB::transaction(function () use ($sector, $filename, $rows, $period): SectorListing {
            $listing = new SectorListing;
            $listing->id = (string) Str::uuid();
            $listing->sector = $sector;
            $listing->period = $period;
            $listing->original_filename = $filename;
            $listing->place_count = count($rows);
            $listing->save();

            foreach (array_chunk($rows, 400) as $chunk) {
                $listing->places()->insert(array_map(static fn (array $row): array => [
                    'id' => (string) Str::uuid(),
                    'listing_id' => $listing->id,
                    'name' => $row['name'],
                    'address' => $row['address'],
                    'postal_code' => $row['postal_code'],
                    'rating' => $row['rating'],
                    'reviews' => $row['reviews'],
                ], $chunk));
            }

            return $listing->refresh();
        });
    }

    /**
     * @return list<array{name: string, address: ?string, postal_code: string, rating: ?float, reviews: int}>
     */
    public function readRows(string $path): array
    {
        $reader = new Reader();
        $reader->open($path);

        $header = null;
        $indexed = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $values = array_map($this->cellString(...), $row->toArray());
                    if ($header === null) {
                        $header = $this->headerMap($values);
                        $missing = array_values(array_diff(
                            ['name', 'postalcode', 'reviews', 'rating'],
                            array_keys($header),
                        ));
                        if ($missing !== []) {
                            $labels = [
                                'name' => 'name',
                                'postalcode' => 'postal_code',
                                'reviews' => 'reviews',
                                'rating' => 'rating',
                            ];
                            throw new RuntimeException(__('panel.sector_listings.errors.columns', [
                                'columns' => implode(', ', array_map(static fn (string $key): string => $labels[$key], $missing)),
                            ]));
                        }
                        continue;
                    }
                    if ($this->rowIsEmpty($values)) {
                        continue;
                    }
                    $parsed = $this->parseRow($header, $values);
                    if ($parsed === null) {
                        continue;
                    }
                    $key = $this->normalize($parsed['name']).'|'.$parsed['postal_code'];
                    $current = $indexed[$key] ?? null;
                    if ($current === null || $parsed['reviews'] > $current['reviews'] || ($parsed['reviews'] === $current['reviews'] && ($parsed['rating'] ?? 0) > ($current['rating'] ?? 0))) {
                        $indexed[$key] = $parsed;
                    }
                }
                break;
            }
        } finally {
            $reader->close();
        }

        if ($header === null) {
            throw new RuntimeException(__('panel.sector_listings.errors.empty'));
        }

        if ($indexed === []) {
            throw new RuntimeException(__('panel.sector_listings.errors.no_rows'));
        }

        return array_values($indexed);
    }

    /**
     * @param  list<string>  $values
     * @return array<string, int>
     */
    private function headerMap(array $values): array
    {
        $map = [];
        foreach ($values as $index => $value) {
            $key = $this->headerKey($value);
            if ($key !== '' && ! isset($map[$key])) {
                $map[$key] = $index;
            }
        }

        return $map;
    }

    private function headerKey(string $value): string
    {
        $value = str_replace("\u{FEFF}", '', $value);
        $value = mb_strtolower(trim($value));
        $value = strtr($value, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);

        return preg_replace('/[^a-z0-9]+/', '', $value) ?? '';
    }

    /**
     * @param  array<string, int>  $header
     * @param  list<string>  $values
     * @return array{name: string, address: ?string, postal_code: string, rating: ?float, reviews: int}|null
     */
    private function parseRow(array $header, array $values): ?array
    {
        $name = trim($values[$header['name']] ?? '');
        $postal = $this->postal($values[$header['postalcode']] ?? '');
        if ($name === '' || $postal === null) {
            return null;
        }

        $address = $this->address($header, $values);

        return [
            'name' => mb_substr($name, 0, 255),
            'address' => $address !== '' ? $address : null,
            'postal_code' => $postal,
            'rating' => $this->rating($values[$header['rating']] ?? ''),
            'reviews' => $this->reviews($values[$header['reviews']] ?? ''),
        ];
    }

    /**
     * @param  array<string, int>  $header
     * @param  list<string>  $values
     */
    private function address(array $header, array $values): ?string
    {
        foreach (['fulladdress', 'address'] as $key) {
            if (! isset($header[$key])) {
                continue;
            }
            $value = trim($values[$header[$key]] ?? '');
            if ($value !== '') {
                return $value;
            }
        }

        $parts = [];
        foreach (['street', 'city', 'state', 'country'] as $key) {
            if (! isset($header[$key])) {
                continue;
            }
            $value = trim($values[$header[$key]] ?? '');
            if ($value !== '') {
                $parts[] = $value;
            }
        }

        return $parts === [] ? null : implode(', ', $parts);
    }

    private function cellString(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value)) {
            return floor($value) == $value
                ? (string) (int) $value
                : rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
        }

        return trim((string) ($value ?? ''));
    }

    /**
     * @param  list<string>  $values
     */
    private function rowIsEmpty(array $values): bool
    {
        foreach ($values as $value) {
            if (trim($value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function postal(string $value): ?string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';
        if ($digits === '' || strlen($digits) > 5) {
            return null;
        }

        return str_pad($digits, 5, '0', STR_PAD_LEFT);
    }

    private function rating(string $value): ?float
    {
        $value = str_replace(',', '.', trim($value));
        if ($value === '' || ! is_numeric($value)) {
            return null;
        }

        return round(max(0, min(5, (float) $value)), 2);
    }

    private function reviews(string $value): int
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        return $digits === '' ? 0 : (int) $digits;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = strtr($value, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);

        return preg_replace('/[^a-z0-9]+/', '', $value) ?? '';
    }
}
