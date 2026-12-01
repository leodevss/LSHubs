<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Visitas do Hub por dia e por tipo de aparelho (celular x computador) --
     * pra saber com número onde o cliente de verdade está. Robôs e prévias de
     * link (WhatsApp, Instagram, Facebook) não contam.
     */
    public function up(): void
    {
        Schema::create('hub_visit_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('mobile')->default(0);
            $table->unsignedInteger('desktop')->default(0);
            $table->unique(['tenant_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_visit_stats');
    }
};
