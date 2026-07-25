<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_order_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->date('due_date')->index();
            $table->enum('status', ['pendente', 'pago', 'atrasado'])->default('pendente')->index();
            // Placeholders for the future Asaas integration -- no integration logic yet.
            $table->string('asaas_charge_id')->nullable();
            $table->text('asaas_pix_qrcode')->nullable();
            $table->string('asaas_boleto_url')->nullable();
            $table->string('asaas_payment_link')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
