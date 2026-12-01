<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lets a lojista run the Catálogo module as a pure showcase (photos +
     * "fale no WhatsApp") instead of the full cart/checkout/orders/delivery
     * flow -- defaults to true so existing catalog tenants keep today's
     * behavior unchanged.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('catalog_show_prices')->default(true)->after('business_type');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('catalog_show_prices');
        });
    }
};
