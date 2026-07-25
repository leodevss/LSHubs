<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Support\TenantContext;
use App\Support\WhatsAppNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:send-invoice-reminders')]
#[Description('Sends a WhatsApp reminder 5 days before, and on the day of, each pending invoice due date.')]
class SendInvoiceReminders extends Command
{
    public function handle(WhatsAppNotifier $notifier): void
    {
        // This runs outside any tenant's request context and must scan
        // across every tenant, so the fail-closed BelongsToTenant scope
        // (which returns zero rows with no tenant bound) has to be bypassed
        // explicitly rather than worked around per-query.
        TenantContext::runWithoutTenant(function () use ($notifier) {
            $this->markOverdue();
            $this->sendForColumn('reminder_5d_sent_at', now()->addDays(5)->toDateString(), 'vence em 5 dias', $notifier);
            $this->sendForColumn('reminder_due_sent_at', now()->toDateString(), 'vence hoje', $notifier);
        });
    }

    /**
     * Nothing else flips a pending invoice to overdue once its due date has
     * passed -- without this it would sit as "pendente" forever no matter
     * how late it is.
     */
    private function markOverdue(): void
    {
        $count = Invoice::query()
            ->where('status', 'pendente')
            ->whereDate('due_date', '<', now()->toDateString())
            ->update(['status' => 'atrasado']);

        $this->info($count.' cobrança(s) marcada(s) como atrasada(s).');
    }

    private function sendForColumn(string $column, string $dueDate, string $whenPhrase, WhatsAppNotifier $notifier): void
    {
        $invoices = Invoice::query()
            ->where('status', 'pendente')
            ->whereDate('due_date', $dueDate)
            ->whereNull($column)
            ->with(['customer', 'tenant'])
            ->get();

        foreach ($invoices as $invoice) {
            $customer = $invoice->customer;

            if (! $customer || ! $customer->phone) {
                continue;
            }

            $message = sprintf(
                "Olá, %s! Sua cobrança de R$ %s %s (%s). Pague por aqui: %s",
                $customer->name,
                number_format($invoice->amount, 2, ',', '.'),
                $whenPhrase,
                $invoice->due_date->format('d/m/Y'),
                $invoice->paymentLinkUrl(),
            );

            $notifier->send($invoice->tenant, $customer->phone, $message);

            $invoice->update([$column => now()]);

            // Firing every message back-to-back reads as bot behaviour to
            // WhatsApp and risks the number getting flagged/banned -- a
            // random human-ish gap between sends is cheap insurance since
            // this only runs once a day in the background.
            sleep(random_int(4, 12));
        }

        $this->info(count($invoices)." lembrete(s) '{$whenPhrase}' processado(s).");
    }
}
