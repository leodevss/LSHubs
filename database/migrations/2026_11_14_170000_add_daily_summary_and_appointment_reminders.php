<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Resumo do dia pro lojista (7h, no WhatsApp que ele escolher) e lembrete
     * de horário na véspera pro cliente, com link pra confirmar ou remarcar.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('daily_summary_enabled')->default(false);
            $table->string('daily_summary_phone', 20)->nullable();
            $table->boolean('appointment_reminders_enabled')->default(true);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('customer_confirmed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['daily_summary_enabled', 'daily_summary_phone', 'appointment_reminders_enabled']);
        });
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['reminder_sent_at', 'customer_confirmed_at']);
        });
    }
};
