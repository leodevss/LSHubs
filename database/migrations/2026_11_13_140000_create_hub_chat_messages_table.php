<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Memória do atendimento por IA no Hub: só de clientes que confirmaram a
     * identidade (CPF + 4 dígitos, ou login no portal). O texto do cliente
     * é gravado já sem CPF/telefone/e-mail (PiiRedactor) e apagado sozinho
     * depois de 90 dias (HubChatMessage::prunable).
     */
    public function up(): void
    {
        Schema::create('hub_chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['user', 'model']);
            $table->text('text');
            $table->timestamps();

            $table->index(['tenant_id', 'customer_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_chat_messages');
    }
};
