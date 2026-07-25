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
            // Self-service signup (Public\Signup): 7-day free trial, then
            // Admin access requires an active paid subscription -- the two
            // columns are independent so a lapsed trial with a later
            // payment still resolves correctly via hasActiveAccess().
            $table->timestamp('trial_ends_at')->nullable()->after('status');
            $table->timestamp('subscription_active_until')->nullable()->after('trial_ends_at');
            // What the signer typed in ("salão de beleza" etc) -- informational
            // only for now, not used for feature gating.
            $table->string('business_type')->nullable()->after('subscription_active_until');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['trial_ends_at', 'subscription_active_until', 'business_type']);
        });
    }
};
