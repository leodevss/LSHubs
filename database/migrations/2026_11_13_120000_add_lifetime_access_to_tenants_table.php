<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Plano vitalício: acesso ao Admin sem trial, sem mensalidade e sem data
     * de vencimento (ver Tenant::hasActiveAccess). Usado pra conta da própria
     * LewSoft e clientes com acordo fechado à parte.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('lifetime_access')->default(false)->after('subscription_active_until');
        });

        DB::table('tenants')
            ->whereIn('subdomain', ['lewsoftt', 'schappo'])
            ->update([
                'lifetime_access' => true,
                'trial_ends_at' => null,
                'subscription_active_until' => null,
            ]);
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('lifetime_access');
        });
    }
};
