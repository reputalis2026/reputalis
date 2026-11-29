<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clients')) {
            DB::table('clients')->where('sector', 'Farmacia')->update(['sector' => 'Farmacias']);
            DB::table('clients')->whereIn('sector', ['Carnicería', 'Carniceria'])->update(['sector' => 'Farmacias']);
        }

        if (! Schema::hasTable('sectors')) {
            return;
        }

        $farmacia = DB::table('sectors')->where('name', 'Farmacia')->first();
        $farmacias = DB::table('sectors')->where('name', 'Farmacias')->first();

        if ($farmacia && ! $farmacias) {
            DB::table('sectors')->where('id', $farmacia->id)->update([
                'name' => 'Farmacias',
                'sort_order' => 1,
                'updated_at' => now(),
            ]);
        }

        $wanted = [
            'Farmacias' => 1,
            'Clínica medicina estética' => 2,
            'Clínicas dentales' => 3,
            'Gimnasio' => 4,
        ];

        foreach ($wanted as $name => $sortOrder) {
            $existing = DB::table('sectors')->where('name', $name)->first();

            if ($existing) {
                DB::table('sectors')->where('id', $existing->id)->update([
                    'sort_order' => $sortOrder,
                    'updated_at' => now(),
                ]);

                continue;
            }

            DB::table('sectors')->insert([
                'name' => $name,
                'sort_order' => $sortOrder,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (['Herbolario', 'Parafarmacia', 'Centro de salud', 'Otro', 'Farmacia', 'Carnicería', 'Carniceria'] as $name) {
            $used = Schema::hasTable('clients')
                && DB::table('clients')->where('sector', $name)->whereNull('deleted_at')->exists();

            if (! $used) {
                DB::table('sectors')->where('name', $name)->delete();
            }
        }

        if (Schema::hasColumn('clients', 'sector')) {
            DB::statement("ALTER TABLE clients ALTER COLUMN sector SET DEFAULT 'Farmacias'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('clients')) {
            DB::table('clients')->where('sector', 'Farmacias')->update(['sector' => 'Farmacia']);
        }

        if (! Schema::hasTable('sectors')) {
            return;
        }

        $farmacias = DB::table('sectors')->where('name', 'Farmacias')->first();
        $farmacia = DB::table('sectors')->where('name', 'Farmacia')->first();

        if ($farmacias && ! $farmacia) {
            DB::table('sectors')->where('id', $farmacias->id)->update([
                'name' => 'Farmacia',
                'sort_order' => 1,
                'updated_at' => now(),
            ]);
        }

        $legacy = [
            'Herbolario' => 2,
            'Parafarmacia' => 3,
            'Centro de salud' => 4,
            'Otro' => 99,
        ];

        foreach ($legacy as $name => $sortOrder) {
            $exists = DB::table('sectors')->where('name', $name)->exists();

            if ($exists) {
                continue;
            }

            DB::table('sectors')->insert([
                'name' => $name,
                'sort_order' => $sortOrder,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasColumn('clients', 'sector')) {
            DB::statement("ALTER TABLE clients ALTER COLUMN sector SET DEFAULT 'Farmacia'");
        }
    }
};
