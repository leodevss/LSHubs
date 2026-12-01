<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chat de atendimento (IA) no Hub Digital -- opcional por lojista,
     * desligado por padrão (Admin > Hub Digital liga/desliga).
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('hub_assistant_enabled')->default(false)->after('hub_tagline');
        });

        DB::table('tenants')
            ->whereIn('subdomain', ['lewsoftt', 'schappo'])
            ->update(['hub_assistant_enabled' => true]);
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('hub_assistant_enabled');
        });
    }
};
