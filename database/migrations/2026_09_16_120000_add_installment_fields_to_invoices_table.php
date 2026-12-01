<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('description')->nullable()->after('amount');
            // Liga as parcelas de uma mesma venda/contrato -- null significa
            // "cobrança avulsa de parcela única", não faz parte de um plano.
            $table->uuid('installment_group_id')->nullable()->after('due_date')->index();
            $table->unsignedTinyInteger('installment_number')->nullable()->after('installment_group_id');
            $table->unsignedTinyInteger('installment_total')->nullable()->after('installment_number');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['description', 'installment_group_id', 'installment_number', 'installment_total']);
        });
    }
};
