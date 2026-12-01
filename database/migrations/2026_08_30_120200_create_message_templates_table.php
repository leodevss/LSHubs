<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->enum('segmento', [
                'salao', 'barbearia', 'esmalteria', 'pet', 'clinica', 'oficina', 'refrigeracao', 'loja', 'outro',
            ])->nullable();
            $table->text('corpo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_templates');
    }
};
