<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // false preserva o comportamento atual pra quem já usa contrato
            // mensal -- só quem marcar isso deixa de ver início/fim/valor.
            $table->boolean('is_one_time_sale')->default(false)->after('contract_monthly_value');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('is_one_time_sale');
        });
    }
};
