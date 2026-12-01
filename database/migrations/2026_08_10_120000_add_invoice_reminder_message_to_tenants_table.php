<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Null means "use the default template" (Tenant::defaultInvoiceReminderMessage())
     * -- lets the lojista customize the wording of the automatic WhatsApp
     * reminder sent for pending/overdue invoices (see SendInvoiceReminders).
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->text('invoice_reminder_message')->nullable()->after('appointment_reschedule_message');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('invoice_reminder_message');
        });
    }
};
