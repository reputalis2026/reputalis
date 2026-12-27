<?php

namespace App\Support\SectorComparison;

use App\Models\Client;
use App\Models\ClientExternalReputationSnapshot;
use App\Models\SectorListing;
use App\Models\SectorPlace;
use App\Support\ExternalReputation\RatingProjection;
use App\Support\Pulse\PulseFormat;
use Illuminate\Support\Collection;

/**
 * Comparativa real a partir del Excel del sector.
 * Si ese sector no tiene listado, devuelve null y la pantalla sigue con datos de demostración.
 */
class SectorListingComparison
{
    /**
     * @return array<string, mixed>|null
     */
    public function dashboard(Client $client): ?array
    {
        $context = $this->context($client);
        if ($context === null) {
            return null;
        }

        $postal = $this->ranked($context['ids'], $context['postals'], $context['you_key'], $context['fallback']);
        $province = $this->provinceRanked($context['ids'], $context['prefix'], $context['you_key'], $context['fallback']);
        $scopes = [
            $this->dashboardScope(
                'postal',
                $this->postalTitle($context['ids'], $context['postals']),
                __('client.dashboard.sector.kpi_average'),
                $postal,
                $this->evolution($context, $context['postals'], false),
                $this->projection($client, $postal),
            ),
        ];

        if ($province !== null && count($province) > count($postal)) {
            $scopes[] = $this->dashboardScope(
                'province',
                __('client.dashboard.sector.scope_province', ['name' => $this->provinceName($context['prefix'])]),
                __('client.dashboard.sector.kpi_average_province'),
                $province,
                $this->evolution($context, $context['postals'], true),
                null,
            );
        }

        return [
            'fake' => false,
            'heading' => __('client.dashboard.sector.heading'),
            'subheading' => __('panel.sector_listings.combined'),
            'scopes' => $scopes,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function pulse(Client $client): ?array
    {
        $context = $this->context($client);
        if ($context === null) {
            return null;
        }

        [$group, $rowLabel] = $this->labels((string) $client->sector);
        $ranked = $this->ranked($context['ids'], $context['postals'], $context['you_key'], $context['fallback']);
        $you = collect($ranked)->firstWhere('is_you', true);
        $position = (int) ($you['position'] ?? 0);
        $analyzed = count($ranked);
        $average = $analyzed > 0 ? round(collect($ranked)->avg('rating'), 2) : 0.0;
        $yourRating = (float) ($you['rating'] ?? 0);
        $projection = $this->projection($client, $ranked);
        $evolution = $this->pulseEvolution($this->evolution($context, $context['postals'], false));
        $province = $this->provinceRanked($context['ids'], $context['prefix'], $context['you_key'], $context['fallback']);
        $territories = [];
        if ($province !== null && count($province) > $analyzed) {
            $provinceYou = collect($province)->firstWhere('is_you', true);
            $provincePosition = (int) ($provinceYou['position'] ?? 0);
            $provinceCount = count($province);
            $territories[] = [
                'kind' => 'Provincia',
                'name' => $this->provinceName($context['prefix']) ?? '—',
                'position' => $provincePosition,
                'ahead' => max(0, $provincePosition - 1),
                'behind' => max(0, $provinceCount - $provincePosition),
                'analyzed' => $provinceCount,
            ];
        }

        $from = max(1, $position - 2);
        $to = $position > 0 ? min($analyzed, $position + 2) : 0;
        $nearby = $position > 0
            ? array_values(array_filter($ranked, fn (array $row): bool => $row['position'] >= $from && $row['position'] <= $to))
            : [];

        return [
            'real' => true,
            'placed' => $you !== null,
            'empty' => $analyzed === 0,
            'postal_code' => implode(', ', $context['postals']),
            'city' => trim((string) ($client->ciudad ?? '')),
            'province' => $this->provinceName($context['prefix']),
            'position' => $position,
            'analyzed' => $analyzed,
            'ahead' => $position > 0 ? $position - 1 : 0,
            'behind' => $position > 0 ? $analyzed - $position : $analyzed,
            'your_rating' => $yourRating,
            'your_reviews' => (int) ($you['reviews'] ?? 0),
            'average' => $average,
            'projection_stars' => (int) ($projection['five_stars'] ?? 0),
            'projection_position' => (int) ($projection['target_position'] ?? 0),
            'histogram' => $this->pulseHistogram($ranked, $yourRating),
            'average_left' => $this->axisPercent($average),
            'you_left' => $this->axisPercent($yourRating),
            'nearby' => $nearby,
            'ranking' => $ranked,
            'evolution' => $evolution,
            'evolution_label' => __('panel.sector_listings.evolution'),
            'group_label' => $group,
            'row_label' => $rowLabel,
            'axis' => ['1,0', '2,0', '3,0', '4,0', '5,0'],
            'territories' => $territories,
        ];
    }

    /**
     * @return array{
     *   ids: list<string>,
     *   history: Collection<int, SectorListing>,
     *   postals: list<string>,
     *   prefix: ?string,
     *   you_key: string,
     *   fallback: ?array{name: string, rating: float, reviews: int}
     * }|null
     */
    private function context(Client $client): ?array
    {
        $sector = trim((string) $client->sector);
        if ($sector === '' || ! SectorListing::query()->where('sector', $sector)->exists()) {
            return null;
        }

        $postals = $client->sectorPostals()->pluck('postal_code')->all();
        if ($postals === []) {
            $own = $this->postal((string) $client->codigo_postal);
            $postals = $own ? [$own] : [];
        }
        if ($postals === []) {
            return null;
        }

        $history = SectorListing::query()
            ->where('sector', $sector)
            ->orderBy('period')
            ->orderBy('created_at')
            ->get()
            ->values();
        if ($history->isEmpty()) {
            return null;
        }

        $prefixes = array_values(array_unique(array_map(fn (string $code): string => substr($code, 0, 2), $postals)));
        $name = trim((string) ($client->namecommercial ?: $client->razon_social));
        $snapshot = $client->latestExternalReputationSnapshot();
        $fallback = null;
        if ($snapshot && $snapshot->source !== ClientExternalReputationSnapshot::SOURCE_SIMULATED && $snapshot->rating !== null && $name !== '') {
            $fallback = [
                'name' => $name,
                'rating' => (float) $snapshot->rating,
                'reviews' => (int) $snapshot->reviews_total,
            ];
        }

        return [
            'ids' => $history->pluck('id')->all(),
            'history' => $history,
            'postals' => $postals,
            'prefix' => count($prefixes) === 1 ? $prefixes[0] : null,
            'you_key' => $this->normalize($name),
            'fallback' => $fallback,
        ];
    }

    /**
     * @param  list<string>  $postals
     * @param  ?array{name: string, rating: float, reviews: int}  $fallback
     * @return list<array{name: string, rating: float, reviews: int, is_you: bool, position: int}>
     */
    private function ranked(array $listingIds, array $postals, string $youKey, ?array $fallback): array
    {
        $places = SectorPlace::query()
            ->whereIn('listing_id', $listingIds)
            ->whereIn('postal_code', $postals)
            ->get(['name', 'postal_code', 'rating', 'reviews']);

        return $this->markAndRank($places, $youKey, $fallback);
    }

    /**
     * @param  ?array{name: string, rating: float, reviews: int}  $fallback
     * @return list<array{name: string, rating: float, reviews: int, is_you: bool, position: int}>|null
     */
    private function provinceRanked(array $listingIds, ?string $prefix, string $youKey, ?array $fallback): ?array
    {
        if ($listingIds === [] || $prefix === null || $this->provinceName($prefix) === null) {
            return null;
        }

        $places = SectorPlace::query()
            ->whereIn('listing_id', $listingIds)
            ->where('postal_code', 'like', $prefix.'%')
            ->get(['name', 'postal_code', 'rating', 'reviews']);

        return $this->markAndRank($places, $youKey, $fallback);
    }

    /**
     * @param  ?array{name: string, rating: float, reviews: int}  $fallback
     * @return list<array{name: string, rating: float, reviews: int, is_you: bool, position: int}>
     */
    private function markAndRank(Collection $places, string $youKey, ?array $fallback): array
    {
        $rowsByPlace = [];
        foreach ($places as $place) {
            $placeKey = $this->normalize((string) $place->name).'|'.$place->postal_code;
            $candidate = [
                'name' => (string) $place->name,
                'rating' => $place->rating === null ? 0.0 : (float) $place->rating,
                'reviews' => (int) $place->reviews,
                'is_you' => false,
                'key' => $this->normalize((string) $place->name),
            ];
            $current = $rowsByPlace[$placeKey] ?? null;
            if ($current === null || $candidate['reviews'] > $current['reviews']) {
                $rowsByPlace[$placeKey] = $candidate;
            }
        }
        $rows = array_values($rowsByPlace);

        $match = null;
        if ($youKey !== '') {
            foreach ($rows as $index => $row) {
                if ($row['key'] === $youKey && ($match === null || $row['reviews'] > $rows[$match]['reviews'])) {
                    $match = $index;
                }
            }
        }

        if ($match !== null) {
            $rows[$match]['is_you'] = true;
        } elseif ($fallback !== null) {
            $rows[] = [
                'name' => $fallback['name'],
                'rating' => $fallback['rating'],
                'reviews' => $fallback['reviews'],
                'is_you' => true,
                'key' => $youKey,
            ];
        }

        usort($rows, static function (array $a, array $b): int {
            if ($a['rating'] === $b['rating']) {
                return $b['reviews'] <=> $a['reviews'] ?: strcmp($a['name'], $b['name']);
            }

            return $b['rating'] <=> $a['rating'];
        });

        $position = 1;
        foreach ($rows as &$row) {
            $row['position'] = $position++;
            unset($row['key']);
        }
        unset($row);

        return $rows;
    }

    /**
     * @param  array{history: Collection<int, SectorListing>, postals: list<string>, prefix: ?string, you_key: string, fallback: ?array{name: string, rating: float, reviews: int}}  $context
     * @param  list<string>  $postals
     * @return list<array{label: string, position: int}>
     */
    private function evolution(array $context, array $postals, bool $province): array
    {
        $points = [];
        $ids = [];
        $months = $context['history']->groupBy(fn (SectorListing $listing): string => $listing->period->format('Y-m'));
        $lastMonth = $months->keys()->last();

        foreach ($months as $month => $listings) {
            foreach ($listings as $listing) {
                $ids[] = $listing->id;
            }
            $fallback = $month === $lastMonth ? $context['fallback'] : null;
            $ranked = $province
                ? ($this->provinceRanked($ids, $context['prefix'], $context['you_key'], $fallback) ?? [])
                : $this->ranked($ids, $postals, $context['you_key'], $fallback);
            $you = collect($ranked)->firstWhere('is_you', true);
            if ($you === null) {
                continue;
            }
            $points[] = [
                'label' => PulseFormat::monthShort($listings->first()->period),
                'position' => (int) $you['position'],
            ];
        }

        return $points;
    }

    /**
     * @param  list<array{name: string, rating: float, reviews: int, is_you: bool, position: int}>  $ranked
     * @param  list<array{label: string, position: int}>  $evolution
     * @return array<string, mixed>
     */
    private function dashboardScope(string $key, string $title, string $averageLabel, array $ranked, array $evolution, ?array $projection = null): array
    {
        $you = collect($ranked)->firstWhere('is_you', true);
        $position = (int) ($you['position'] ?? 0);
        $count = count($ranked);
        $average = $count > 0 ? round(collect($ranked)->avg('rating'), 2) : 0.0;
        $yourRating = (float) ($you['rating'] ?? 0);

        return [
            'key' => $key,
            'title' => $title,
            'average_label' => $averageLabel,
            'chart_type' => 'histogram',
            'your_rating' => $yourRating,
            'your_reviews' => (int) ($you['reviews'] ?? 0),
            'market_average' => $average,
            'analyzed' => $count,
            'position' => $position,
            'ahead' => $position > 0 ? $position - 1 : 0,
            'behind' => $position > 0 ? $count - $position : $count,
            'projection' => $projection,
            'competitors' => $ranked,
            'charts' => [
                'scatter' => [
                    'average' => $average,
                    'points' => array_map(static fn (array $row): array => [
                        'x' => $row['rating'],
                        'y' => $row['reviews'],
                        'name' => $row['name'],
                        'position' => $row['position'],
                        'is_you' => $row['is_you'],
                    ], $ranked),
                    'youLabel' => __('client.dashboard.sector.you_label'),
                    'averageLabel' => __('client.dashboard.sector.average_short'),
                    'xLabel' => __('client.dashboard.sector.axis_rating'),
                    'yLabel' => __('client.dashboard.sector.axis_reviews'),
                ],
                'histogram' => $this->dashboardHistogram($ranked, $yourRating, $average),
                'evolution' => [
                    'labels' => array_column($evolution, 'label'),
                    'positions' => array_column($evolution, 'position'),
                    'analyzed' => $count,
                    'seriesLabel' => __('client.dashboard.sector.evolution_series'),
                    'pointSuffix' => __('client.dashboard.sector.position_of', [
                        'position' => ':pos',
                        'total' => $count,
                    ]),
                ],
            ],
        ];
    }

    /**
     * Mínimo de reseñas de 5★ para subir al menos un puesto.
     * La nota sube cuando Google pasa a la décima siguiente, igual que en reputación externa.
     *
     * @param  list<array{name: string, rating: float, reviews: int, is_you: bool, position: int}>  $ranked
     * @return array{five_stars: int, target_position: int}|null
     */
    private function projection(Client $client, array $ranked): ?array
    {
        $you = collect($ranked)->firstWhere('is_you', true);
        if ($you === null || (int) $you['position'] <= 1) {
            return null;
        }

        $snapshot = $client->latestExternalReputationSnapshot();
        if (! $snapshot || $snapshot->source === ClientExternalReputationSnapshot::SOURCE_SIMULATED) {
            return null;
        }

        $stars = $snapshot->starsBreakdown();
        if (array_sum($stars) <= 0) {
            return null;
        }

        $position = (int) $you['position'];
        $positionAfter = function (int $added) use ($ranked, $you, $stars): ?int {
            $next = $stars;
            $next[5] = (int) $next[5] + $added;
            $displayed = $this->displayedTenth($next);
            if ($displayed === null) {
                return null;
            }

            return $this->positionWith($ranked, (string) $you['name'], $displayed, (int) $you['reviews'] + $added);
        };

        $upper = 1;
        $limit = 100000;
        while ($upper < $limit) {
            $reached = $positionAfter($upper);
            if ($reached !== null && $reached < $position) {
                break;
            }
            $upper *= 2;
        }

        $reached = $positionAfter(min($upper, $limit));
        if ($reached === null || $reached >= $position) {
            return null;
        }

        $low = 1;
        $high = min($upper, $limit);
        while ($low < $high) {
            $mid = intdiv($low + $high, 2);
            $midPosition = $positionAfter($mid);
            if ($midPosition !== null && $midPosition < $position) {
                $high = $mid;
            } else {
                $low = $mid + 1;
            }
        }

        $target = $positionAfter($low);
        if ($target === null || $target >= $position) {
            return null;
        }

        return [
            'five_stars' => $low,
            'target_position' => $target,
        ];
    }

    /**
     * Décima que enseña Google. 4,5 se muestra desde 4,45, no desde 4,50.
     *
     * @param  array{1?: int, 2?: int, 3?: int, 4?: int, 5?: int}  $stars
     */
    private function displayedTenth(array $stars): ?float
    {
        $total = (int) ($stars[1] ?? 0) + (int) ($stars[2] ?? 0) + (int) ($stars[3] ?? 0) + (int) ($stars[4] ?? 0) + (int) ($stars[5] ?? 0);
        if ($total <= 0) {
            return null;
        }

        $raw = (
            1 * (int) ($stars[1] ?? 0)
            + 2 * (int) ($stars[2] ?? 0)
            + 3 * (int) ($stars[3] ?? 0)
            + 4 * (int) ($stars[4] ?? 0)
            + 5 * (int) ($stars[5] ?? 0)
        ) / $total;

        $shown = 1.0;
        for ($step = 10; $step <= 50; $step++) {
            $tenth = $step / 10;
            if ($raw + 1e-9 >= RatingProjection::thresholdForDisplayed($tenth)) {
                $shown = $tenth;
            }
        }

        return $shown;
    }

    /**
     * @param  list<array{name: string, rating: float, reviews: int, is_you: bool, position: int}>  $ranked
     */
    private function positionWith(array $ranked, string $name, float $rating, int $reviews): int
    {
        $rows = [];
        foreach ($ranked as $row) {
            if (! empty($row['is_you'])) {
                continue;
            }
            $rows[] = $row;
        }
        $rows[] = [
            'name' => $name,
            'rating' => $rating,
            'reviews' => $reviews,
            'is_you' => true,
        ];

        usort($rows, static function (array $a, array $b): int {
            if ($a['rating'] === $b['rating']) {
                return $b['reviews'] <=> $a['reviews'] ?: strcmp($a['name'], $b['name']);
            }

            return $b['rating'] <=> $a['rating'];
        });

        foreach ($rows as $index => $row) {
            if (! empty($row['is_you'])) {
                return $index + 1;
            }
        }

        return count($rows);
    }

    /**
     * @param  list<array{rating: float}>  $ranked
     * @return array{categories: list<string>, counts: list<int>, your_rating: float, average: float, youLabel: string, averageLabel: string}
     */
    private function dashboardHistogram(array $ranked, float $yourRating, float $average): array
    {
        $buckets = [];
        for ($step = 10; $step <= 50; $step++) {
            $buckets[number_format($step / 10, 1, '.', '')] = 0;
        }
        foreach ($ranked as $row) {
            $bucket = number_format(max(1, min(5, round($row['rating'], 1))), 1, '.', '');
            $buckets[$bucket] = ($buckets[$bucket] ?? 0) + 1;
        }

        return [
            'categories' => array_keys($buckets),
            'counts' => array_values($buckets),
            'your_rating' => $yourRating,
            'average' => $average,
            'youLabel' => __('client.dashboard.sector.you_label'),
            'averageLabel' => __('client.dashboard.sector.average_short'),
        ];
    }

    /**
     * @param  list<array{rating: float, is_you: bool}>  $ranked
     * @return list<array{rating: float, count: int, yours: bool, height: float}>
     */
    private function pulseHistogram(array $ranked, float $yourRating): array
    {
        $counts = [];
        for ($step = 10; $step <= 50; $step += 2) {
            $counts[number_format($step / 10, 1, '.', '')] = 0;
        }
        $yourBucket = number_format(max(1, min(5, round($yourRating * 5) / 5)), 1, '.', '');
        foreach ($ranked as $row) {
            $bucket = number_format(max(1, min(5, round(((float) $row['rating']) * 5) / 5)), 1, '.', '');
            if (isset($counts[$bucket])) {
                $counts[$bucket]++;
            }
        }
        $max = max(1, ...array_values($counts));
        $bars = [];
        foreach ($counts as $rating => $count) {
            $bars[] = [
                'rating' => (float) $rating,
                'count' => $count,
                'yours' => $rating === $yourBucket,
                'height' => $count > 0 ? max(12, ($count / $max) * 100) : 0,
            ];
        }

        return $bars;
    }

    /**
     * @param  list<array{label: string, position: int}>  $points
     * @return list<array{label: string, position: int, height: float}>
     */
    private function pulseEvolution(array $points): array
    {
        if ($points === []) {
            return [];
        }
        $positions = array_column($points, 'position');
        $max = max($positions);
        $min = min($positions);
        $rows = [];
        foreach ($points as $index => $point) {
            $height = $max === $min ? 70 : 30 + (($max - $point['position']) / ($max - $min)) * 70;
            $rows[] = [
                'label' => $point['label'],
                'position' => $point['position'],
                'height' => $index === count($points) - 1 ? max($height, 46) : $height,
            ];
        }

        return $rows;
    }

    /**
     * @param  list<string>  $listingIds
     * @param  list<string>  $postals
     */
    private function postalTitle(array $listingIds, array $postals): string
    {
        $towns = [];
        foreach ($postals as $code) {
            $town = $this->townForPostal($listingIds, $code);
            if ($town !== null) {
                $towns[$town] = $town;
            }
        }

        if ($towns !== []) {
            return implode(', ', array_values($towns));
        }

        $shown = array_slice($postals, 0, 8);
        $title = implode(', ', $shown);
        if (count($postals) > 8) {
            $title .= '…';
        }

        return __('panel.sector_listings.postal_scope', ['codes' => $title]);
    }

    /**
     * @param  list<string>  $listingIds
     */
    private function townForPostal(array $listingIds, string $code): ?string
    {
        $counts = [];
        $addresses = SectorPlace::query()
            ->whereIn('listing_id', $listingIds)
            ->where('postal_code', $code)
            ->pluck('address');

        foreach ($addresses as $address) {
            $town = $this->townFromAddress((string) $address, $code);
            if ($town === null) {
                continue;
            }
            $counts[$town] = ($counts[$town] ?? 0) + 1;
        }

        if ($counts === []) {
            return null;
        }

        arsort($counts);

        return array_key_first($counts);
    }

    private function townFromAddress(string $address, string $code): ?string
    {
        if (! preg_match('/\b'.preg_quote($code, '/').'\s+([^,]+)/u', $address, $match)) {
            return null;
        }

        $town = trim($match[1]);
        if ($town === '' || mb_strlen($town) < 3 || preg_match('/^\d+$/', $town) === 1) {
            return null;
        }

        if (mb_strtolower($town) === 'playa') {
            return null;
        }

        return $town;
    }

    private function axisPercent(float $rating): float
    {
        return max(0, min(100, (($rating - 1) / 4) * 100));
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function labels(string $sector): array
    {
        return match ($sector) {
            'Gimnasio' => ['gimnasios', 'Gimnasio'],
            'Clínica medicina estética', 'Clínicas dentales' => ['clínicas', 'Clínica'],
            default => ['farmacias', 'Farmacia'],
        };
    }

    private function provinceName(?string $prefix): ?string
    {
        if ($prefix === null) {
            return null;
        }

        return [
            '01' => 'Álava', '02' => 'Albacete', '03' => 'Alicante', '04' => 'Almería',
            '05' => 'Ávila', '06' => 'Badajoz', '07' => 'Baleares', '08' => 'Barcelona',
            '09' => 'Burgos', '10' => 'Cáceres', '11' => 'Cádiz', '12' => 'Castellón',
            '13' => 'Ciudad Real', '14' => 'Córdoba', '15' => 'A Coruña', '16' => 'Cuenca',
            '17' => 'Girona', '18' => 'Granada', '19' => 'Guadalajara', '20' => 'Gipuzkoa',
            '21' => 'Huelva', '22' => 'Huesca', '23' => 'Jaén', '24' => 'León',
            '25' => 'Lleida', '26' => 'La Rioja', '27' => 'Lugo', '28' => 'Madrid',
            '29' => 'Málaga', '30' => 'Murcia', '31' => 'Navarra', '32' => 'Ourense',
            '33' => 'Asturias', '34' => 'Palencia', '35' => 'Las Palmas', '36' => 'Pontevedra',
            '37' => 'Salamanca', '38' => 'Santa Cruz de Tenerife', '39' => 'Cantabria', '40' => 'Segovia',
            '41' => 'Sevilla', '42' => 'Soria', '43' => 'Tarragona', '44' => 'Teruel',
            '45' => 'Toledo', '46' => 'Valencia', '47' => 'Valladolid', '48' => 'Bizkaia',
            '49' => 'Zamora', '50' => 'Zaragoza', '51' => 'Ceuta', '52' => 'Melilla',
        ][$prefix] ?? null;
    }

    private function postal(string $value): ?string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';
        if (strlen($digits) < 4 || strlen($digits) > 5) {
            return null;
        }

        return str_pad($digits, 5, '0', STR_PAD_LEFT);
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = strtr($value, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);

        return preg_replace('/[^a-z0-9]+/', '', $value) ?? '';
    }
}
