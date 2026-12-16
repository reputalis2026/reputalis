<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_improvement_configs', function (Blueprint $table) {
            $table->boolean('device_surveys_unlimited')->default(false);
        });

        Schema::dropIfExists('survey_device_settings');
    }

    public function down(): void
    {
        Schema::create('survey_device_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('unlimited')->default(false);
            $table->timestampsTz();
        });

        Schema::table('client_improvement_configs', function (Blueprint $table) {
            $table->dropColumn('device_surveys_unlimited');
        });
    }
};
