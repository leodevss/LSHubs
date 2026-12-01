<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Comprovante de pagamento no WhatsApp: quando a cobrança é paga (Asaas
     * ou "marcar como pago"), o Léo manda pro cliente a confirmação com o
     * comprovante. receipt_sent_at evita mandar duas vezes (o Asaas pode
     * repetir o aviso de pagamento).
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('payment_receipt_enabled')->default(true);
            $table->text('payment_receipt_message')->nullable();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('receipt_url', 500)->nullable();
            $table->string('paid_via', 20)->nullable(); // asaas | manual
            $table->timestamp('receipt_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn(['payment_receipt_enabled', 'payment_receipt_message']));
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn(['receipt_url', 'paid_via', 'receipt_sent_at']));
    }
};
