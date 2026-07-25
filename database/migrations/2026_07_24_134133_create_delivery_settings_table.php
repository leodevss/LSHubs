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
        Schema::create('delivery_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            // Same mon..sun => ["open","close"] shape as Professional::working_hours,
            // just tenant-wide (store capacity) instead of per-person.
            $table->json('working_hours')->nullable();
            $table->unsignedInteger('slot_duration_minutes')->default(120);
            $table->unsignedInteger('capacity_per_slot')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_settings');
    }
};
