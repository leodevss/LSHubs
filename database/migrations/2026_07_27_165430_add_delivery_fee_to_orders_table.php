<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('delivery_fee', 8, 2)->default(0)->after('total_amount');
            $table->decimal('delivery_distance_km', 8, 2)->nullable()->after('delivery_fee');
            // Snapshot of the resolved delivery coordinate -- lets the
            // lojista open the exact drop-off point in maps, same spirit as
            // the delivery_address_* snapshot columns already on this table.
            $table->decimal('delivery_latitude', 10, 7)->nullable()->after('delivery_address_zip');
            $table->decimal('delivery_longitude', 10, 7)->nullable()->after('delivery_latitude');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_fee', 'delivery_distance_km', 'delivery_latitude', 'delivery_longitude']);
        });
    }
};
