<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sector_listings', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('sector', 100);
            $table->date('period');
            $table->string('original_filename')->nullable();
            $table->unsignedInteger('place_count')->default(0);
            $table->timestampsTz();

            $table->unique(['sector', 'period']);
        });

        Schema::create('sector_places', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('listing_id');
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('postal_code', 10);
            $table->decimal('rating', 4, 2)->nullable();
            $table->unsignedInteger('reviews')->default(0);

            $table->foreign('listing_id')
                ->references('id')
                ->on('sector_listings')
                ->cascadeOnDelete();
            $table->index(['listing_id', 'postal_code']);
        });

        Schema::create('client_sector_postals', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('client_id');
            $table->string('postal_code', 10);

            $table->foreign('client_id')
                ->references('id')
                ->on('clients')
                ->cascadeOnDelete();
            $table->unique(['client_id', 'postal_code']);
        });

        $apolloIds = DB::table('clients')
            ->whereNull('deleted_at')
            ->where('namecommercial', 'ilike', 'Apollo Fitness%')
            ->pluck('id');

        $codes = ['29670', '29601', '29602', '29600', '29603', '29604', '29660'];

        foreach ($apolloIds as $clientId) {
            foreach ($codes as $code) {
                DB::table('client_sector_postals')->insertOrIgnore([
                    'client_id' => $clientId,
                    'postal_code' => $code,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('client_sector_postals');
        Schema::dropIfExists('sector_places');
        Schema::dropIfExists('sector_listings');
    }
};
