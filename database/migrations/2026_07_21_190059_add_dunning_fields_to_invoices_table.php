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
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('asaas_dunning_id')->nullable()->after('asaas_payment_link');
            $table->timestamp('dunning_requested_at')->nullable()->after('asaas_dunning_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['asaas_dunning_id', 'dunning_requested_at']);
        });
    }
};
