<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('contracted_duration', 10)->nullable()->after('fecha_fin');
            $table->date('contracted_end_date')->nullable()->after('contracted_duration');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['contracted_duration', 'contracted_end_date']);
        });
    }
};
