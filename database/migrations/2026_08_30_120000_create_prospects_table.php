<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prospects', function (Blueprint $table) {
            $table->id();
            $table->string('nome_negocio');
            $table->enum('segmento', [
                'salao', 'barbearia', 'esmalteria', 'pet', 'clinica', 'oficina', 'refrigeracao', 'loja', 'outro',
            ])->default('outro')->index();
            $table->string('cidade')->nullable();
            $table->string('telefone_whatsapp')->nullable();
            $table->string('instagram_handle')->nullable();
            $table->string('link_bio_atual')->nullable();
            $table->boolean('usa_linktree')->default(false);
            $table->string('gancho')->nullable();
            $table->enum('status', [
                'novo', 'abordado', 'respondeu', 'interessado', 'negociando', 'fechado', 'recusou', 'sem_resposta',
            ])->default('novo')->index();
            $table->enum('temperatura', ['frio', 'morno', 'quente'])->default('frio');
            $table->text('observacoes')->nullable();
            $table->date('data_ultimo_contato')->nullable();
            $table->date('data_proximo_followup')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prospects');
    }
};
