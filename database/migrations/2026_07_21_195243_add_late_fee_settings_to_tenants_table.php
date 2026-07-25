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
            // Null means "don't charge anything extra" -- not everyone
            // wants this on. fine is a one-time % applied once overdue;
            // interest accrues monthly (Asaas prorates it per day itself).
            $table->decimal('late_fine_percentage', 5, 2)->nullable()->after('asaas_webhook_token');
            $table->decimal('late_interest_percentage', 5, 2)->nullable()->after('late_fine_percentage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['late_fine_percentage', 'late_interest_percentage']);
        });
    }
};
