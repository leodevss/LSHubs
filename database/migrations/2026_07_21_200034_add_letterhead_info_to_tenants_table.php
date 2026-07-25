<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            // For the printed letterhead (orçamentos em PDF) -- separate
            // from the Hub's own address/map fields, since this is the
            // formal registered business info, not "how to find the shop".
            $table->string('document_number')->nullable()->after('logo_path');
            $table->string('state_registration')->nullable()->after('document_number');
            $table->string('letterhead_address')->nullable()->after('state_registration');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['document_number', 'state_registration', 'letterhead_address']);
        });
    }
};
