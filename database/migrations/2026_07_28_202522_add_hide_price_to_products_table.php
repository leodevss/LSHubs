<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Some products (used phones, negotiable items) the lojista doesn't want
     * a fixed price shown for -- when true, the catalog hides the price and
     * "Adicionar ao carrinho" entirely, leaving only "Comprar no WhatsApp".
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('hide_price')->default(false)->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('hide_price');
        });
    }
};
