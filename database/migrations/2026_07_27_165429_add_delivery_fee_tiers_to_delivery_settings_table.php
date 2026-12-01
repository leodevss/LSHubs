<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_settings', function (Blueprint $table) {
            // Array of {"up_to_km": float, "fee": float}, ascending -- the
            // last tier's up_to_km is the store's max delivery radius. Null
            // (or empty array) means the fee feature isn't configured, so
            // checkout keeps charging R$0 for delivery, same as before this
            // feature existed.
            $table->json('delivery_fee_tiers')->nullable()->after('capacity_per_slot');
        });
    }

    public function down(): void
    {
        Schema::table('delivery_settings', function (Blueprint $table) {
            $table->dropColumn('delivery_fee_tiers');
        });
    }
};
