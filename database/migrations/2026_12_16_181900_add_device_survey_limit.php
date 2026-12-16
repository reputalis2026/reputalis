<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_improvement_configs', function (Blueprint $table) {
            $table->unsignedTinyInteger('device_survey_limit')->default(5);
        });

        Schema::create('survey_device_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('unlimited')->default(false);
            $table->timestampsTz();
        });

        DB::table('survey_device_settings')->insert([
            'unlimited' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_device_settings');

        Schema::table('client_improvement_configs', function (Blueprint $table) {
            $table->dropColumn('device_survey_limit');
        });
    }
};
