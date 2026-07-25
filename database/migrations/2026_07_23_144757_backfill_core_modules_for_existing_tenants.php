<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Cobranças/Ordens de Serviço/Contrato just became opt-in modules
     * (tenant_modules), gating the client portal's nav tabs -- every tenant
     * that existed before this change already relies on them being visible,
     * so without this backfill they'd all lose those screens the moment the
     * gating code ships. New signups from here on pick these for themselves
     * in Public\Signup (pre-checked by default there).
     */
    public function up(): void
    {
        $now = now();
        $tenantIds = DB::table('tenants')->whereNull('deleted_at')->pluck('id');

        foreach ($tenantIds as $tenantId) {
            foreach (['invoicing', 'service_orders', 'contract'] as $moduleKey) {
                DB::table('tenant_modules')->insertOrIgnore([
                    'tenant_id' => $tenantId,
                    'module_key' => $moduleKey,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('tenant_modules')->whereIn('module_key', ['invoicing', 'service_orders', 'contract'])->delete();
    }
};
