<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sininho do painel: avisos pro lojista (pedido novo, horário marcado ou
     * desmarcado pelo cliente, pagamento recebido, avaliação nova). E a data
     * da última cobrança manual pelo WhatsApp ("Cobrar no WhatsApp").
     */
    public function up(): void
    {
        Schema::create('admin_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('title', 120);
            $table->string('body', 255)->nullable();
            $table->string('url', 255)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'read_at']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->timestamp('manual_reminder_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notifications');
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn('manual_reminder_sent_at'));
    }
};
