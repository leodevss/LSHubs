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
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('fulfillment_method', ['retirada', 'entrega'])->default('retirada')->after('status');
            // Snapshot of the delivery address at order time -- same column
            // names as customers.address_*, but independent of whatever the
            // customer's profile says later (mirrors how order_items snapshot
            // product name/price instead of living-referencing Product).
            $table->string('delivery_address_line')->nullable();
            $table->string('delivery_address_number')->nullable();
            $table->string('delivery_address_neighborhood')->nullable();
            $table->string('delivery_address_city')->nullable();
            $table->string('delivery_address_state', 2)->nullable();
            $table->string('delivery_address_zip')->nullable();
            $table->timestamp('scheduled_slot_starts_at')->nullable();
            $table->timestamp('scheduled_slot_ends_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'fulfillment_method',
                'delivery_address_line', 'delivery_address_number', 'delivery_address_neighborhood',
                'delivery_address_city', 'delivery_address_state', 'delivery_address_zip',
                'scheduled_slot_starts_at', 'scheduled_slot_ends_at',
            ]);
        });
    }
};
