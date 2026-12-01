<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Relatar problema": o lojista avisa a equipe do LSHubs quando o Léo (ou
     * outra tela) faz algo errado. Vai pro painel.lshubs.com e por e-mail. Não
     * é dado da loja -- é suporte da plataforma, por isso não tem escopo de tenant.
     */
    public function up(): void
    {
        Schema::create('support_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 30)->default('leo');
            $table->text('message');
            $table->json('transcript')->nullable();
            $table->string('status', 20)->default('aberto');
            $table->text('dev_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_reports');
    }
};
