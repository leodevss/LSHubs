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
            // The tenant as a *customer* inside LewSoft's own Asaas account
            // (for the LSHubs subscription itself) -- unrelated to
            // asaas_api_key, which is the tenant's OWN Asaas account for
            // billing their customers.
            $table->string('platform_asaas_customer_id')->nullable()->after('business_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('platform_asaas_customer_id');
        });
    }
};
