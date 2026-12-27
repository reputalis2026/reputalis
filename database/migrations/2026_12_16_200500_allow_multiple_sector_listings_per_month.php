<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sector_listings', function (Blueprint $table) {
            $table->dropUnique(['sector', 'period']);
        });
    }

    public function down(): void
    {
        Schema::table('sector_listings', function (Blueprint $table) {
            $table->unique(['sector', 'period']);
        });
    }
};
