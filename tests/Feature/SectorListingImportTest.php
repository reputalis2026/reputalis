<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\SectorPlace;
use App\Models\SectorListing;
use App\Support\SectorComparison\SectorListingComparison;
use App\Support\SectorComparison\SectorListingImporter;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Tests\TestCase;

class SectorListingImportTest extends TestCase
{
    public function test_excel_uploads_are_kept_and_filtered_by_postal_code(): void
    {
        $client = Client::query()->where('namecommercial', 'ilike', 'Apollo Fitness%')->first();
        $this->assertNotNull($client);
        $originalSector = $client->sector;
        $full = $this->workbook([
            ['name', "full address\u{00A0}", 'postal code', 'reviews', 'rating', 'phone'],
            ['Beta Gym', 'Calle 1', '29601', 10, 4.2, '600'],
            ['Alfa Gym', 'Calle 2', '29670', 50, 4.8, '611'],
            ['Fuera', 'Calle 3', '29001', 99, 5, '622'],
        ]);
        $smaller = $this->workbook([
            ['name', 'full_address', 'postal_code', 'reviews', 'rating'],
            ['Solo Gym', 'Calle 4', '29670', 3, 3.5],
        ]);
        $broken = $this->workbook([
            ['name', 'full_address', 'postal_code', 'rating'],
            ['Nadie', 'Calle 5', '29670', 4],
        ]);

        try {
            $listing = app(SectorListingImporter::class)->addListing('Sector prueba', $full, 'gimnasios.xlsx');
            $this->assertSame(3, $listing->place_count);
            $this->assertSame('Calle 2', SectorPlace::query()->where('listing_id', $listing->id)->where('name', 'Alfa Gym')->value('address'));

            $client->sector = 'Sector prueba';
            $client->save();

            $added = app(SectorListingImporter::class)->addListing('Sector prueba', $smaller, 'menor.xlsx');
            $this->assertSame(1, $added->place_count);
            $this->assertNotSame($listing->id, $added->id);
            $this->assertSame(3, $listing->fresh()->place_count);
            $this->assertSame(2, SectorListing::query()->where('sector', 'Sector prueba')->count());

            $pulse = app(SectorListingComparison::class)->pulse($client->fresh());
            $this->assertNotNull($pulse);
            $byName = collect($pulse['ranking'])->keyBy('name');
            $this->assertTrue($byName->has('Alfa Gym'));
            $this->assertTrue($byName->has('Beta Gym'));
            $this->assertTrue($byName->has('Solo Gym'));
            $this->assertFalse($byName->has('Fuera'));
            $this->assertLessThan($byName['Beta Gym']['position'], $byName['Alfa Gym']['position']);

            try {
                app(SectorListingImporter::class)->addListing('Sector prueba', $broken, 'roto.xlsx');
                $this->fail('El Excel sin la columna reviews no debe guardarse.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('reviews', $exception->getMessage());
            }
            $this->assertSame(2, SectorListing::query()->where('sector', 'Sector prueba')->count());
            $this->assertSame(3, SectorPlace::query()->where('listing_id', $listing->id)->count());
        } finally {
            $client->sector = $originalSector;
            $client->save();
            SectorListing::query()->where('sector', 'Sector prueba')->delete();
            @unlink($full);
            @unlink($smaller);
            @unlink($broken);
        }
    }

    /**
     * @param  list<list<string|int|float>>  $rows
     */
    private function workbook(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sector').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        return $path;
    }
}
