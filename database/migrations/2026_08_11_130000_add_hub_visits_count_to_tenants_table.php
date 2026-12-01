<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simple running total of Hub Digital page views -- not rigorous
     * analytics (no dedup by visitor/session), just enough for a lojista to
     * see whether their link is actually being used.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->unsignedInteger('hub_visits_count')->default(0)->after('catalog_show_prices');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('hub_visits_count');
        });
    }
};
