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
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            // Nullable: an orçamento is very often for a prospect who isn't
            // a registered Customer yet -- these free-text fields cover
            // that case (matching the old paper form's Nome/Local/Contato).
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client_name');
            $table->string('client_location')->nullable();
            $table->string('client_contact')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotes');
    }
};
