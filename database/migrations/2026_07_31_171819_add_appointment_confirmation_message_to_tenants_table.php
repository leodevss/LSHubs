<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Null means "use the default template" (Tenant::defaultAppointmentConfirmationMessage())
     * -- lets the lojista customize the wording of the automatic WhatsApp
     * message sent when a customer books via the public Agendamento page.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->text('appointment_confirmation_message')->nullable()->after('whatsapp_sender_number');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('appointment_confirmation_message');
        });
    }
};
