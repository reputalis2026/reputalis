<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $names = [
            'clínica medicina estética' => 'Clínica medicina estética',
            'clínicas dentales' => 'Clínicas dentales',
            'gimnasio' => 'Gimnasio',
        ];

        foreach ($names as $from => $to) {
            if (Schema::hasTable('clients')) {
                DB::table('clients')->where('sector', $from)->update(['sector' => $to]);
            }

            if (! Schema::hasTable('sectors')) {
                continue;
            }

            $current = DB::table('sectors')->where('name', $from)->first();
            $capitalized = DB::table('sectors')->where('name', $to)->first();

            if ($current && ! $capitalized) {
                DB::table('sectors')->where('id', $current->id)->update([
                    'name' => $to,
                    'updated_at' => now(),
                ]);
            } elseif ($current && $capitalized) {
                DB::table('sectors')->where('id', $current->id)->delete();
            }
        }
    }

    public function down(): void
    {
        $names = [
            'Clínica medicina estética' => 'clínica medicina estética',
            'Clínicas dentales' => 'clínicas dentales',
            'Gimnasio' => 'gimnasio',
        ];

        foreach ($names as $from => $to) {
            if (Schema::hasTable('clients')) {
                DB::table('clients')->where('sector', $from)->update(['sector' => $to]);
            }

            if (! Schema::hasTable('sectors')) {
                continue;
            }

            $current = DB::table('sectors')->where('name', $from)->first();
            $lower = DB::table('sectors')->where('name', $to)->first();

            if ($current && ! $lower) {
                DB::table('sectors')->where('id', $current->id)->update([
                    'name' => $to,
                    'updated_at' => now(),
                ]);
            }
        }
    }
};
