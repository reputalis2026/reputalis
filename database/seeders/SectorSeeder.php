<?php

namespace Database\Seeders;

use App\Models\Sector;
use Illuminate\Database\Seeder;

class SectorSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['name' => 'Farmacias', 'sort_order' => 1],
            ['name' => 'Clínica medicina estética', 'sort_order' => 2],
            ['name' => 'Clínicas dentales', 'sort_order' => 3],
            ['name' => 'Gimnasio', 'sort_order' => 4],
        ];

        foreach ($defaults as $sector) {
            Sector::firstOrCreate(
                ['name' => $sector['name']],
                ['sort_order' => $sector['sort_order']]
            );
        }
    }
}
