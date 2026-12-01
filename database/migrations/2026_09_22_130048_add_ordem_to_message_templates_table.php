<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('message_templates', function (Blueprint $table) {
            // Posição dentro de uma sequência de abordagem do mesmo segmento
            // (ex.: 1 = pergunta abridora, 2 = pitch depois que ela responde).
            // Só importa quando existe mais de um template de abordagem pro
            // mesmo segmento -- com só um, ordem 1 não muda nada.
            $table->unsignedTinyInteger('ordem')->default(1)->after('segmento');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('message_templates', function (Blueprint $table) {
            $table->dropColumn('ordem');
        });
    }
};
