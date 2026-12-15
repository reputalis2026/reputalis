<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('support_whatsapp', 30)->nullable()->after('support_email');
            $table->string('support_contact_name')->nullable()->after('support_whatsapp');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['support_whatsapp', 'support_contact_name']);
        });
    }
};
