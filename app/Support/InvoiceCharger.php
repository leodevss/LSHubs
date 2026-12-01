<?php

namespace App\Support;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Invoice;
use Illuminate\Support\Collection;

/**
 * "Cobrar no WhatsApp": o lojista manda na hora a mensagem de cobrança, sem
 * esperar o lembrete automático. Usa os mesmos textos dos lembretes (com o
 * jeito de conversa do Léo) e nunca cobra a mesma fatura duas vezes em menos
 * de 20h -- dois toques sem querer não viram duas mensagens pro cliente.
 */
class InvoiceCharger
{
    public const COOLDOWN_HOURS = 20;

    public static function isUnpaid(Invoice $invoice): bool
    {
        return in_array($invoice->status, ['pendente', 'atrasado'], true);
    }

    public static function isLate(Invoice $invoice): bool
    {
        return $invoice->status === 'atrasado'
            || ($invoice->status === 'pendente' && $invoice->due_date->lt(now()->startOfDay()));
    }

    public static function recentlyCharged(Invoice $invoice): bool
    {
        return $invoice->manual_reminder_sent_at !== null
            && $invoice->manual_reminder_sent_at->gt(now()->subHours(self::COOLDOWN_HOURS));
    }

    /** A cobrança que vale cobrar primeiro: a atrasada mais antiga, senão a próxima a vencer. */
    public static function pick(Collection $invoices): ?Invoice
    {
        $unpaid = $invoices->filter(fn (Invoice $i) => self::isUnpaid($i))->sortBy('due_date');

        return $unpaid->first(fn (Invoice $i) => self::isLate($i)) ?? $unpaid->first();
    }

    public static function message(Invoice $invoice): string
    {
        $tenant = $invoice->tenant ?? TenantContext::current();
        $values = [
            'nome' => (string) $invoice->customer?->name,
            'valor' => number_format((float) $invoice->amount, 2, ',', '.'),
            'vencimento' => $invoice->due_date->format('d/m/Y'),
            'descricao' => collect([$invoice->installmentLabel(), $invoice->description])->filter()->implode(' · '),
            'link' => $invoice->paymentLinkUrl(),
        ];

        if (self::isLate($invoice)) {
            return $tenant->renderInvoiceOverdueMessage($values);
        }

        $quando = $invoice->due_date->isToday() ? 'vence *hoje*' : 'vence no dia '.$invoice->due_date->format('d/m');

        return $tenant->renderInvoiceReminderMessage($values + ['quando' => $quando]);
    }

    /**
     * @return 'sent'|'no_phone'|'recent'|'paid'
     */
    public static function send(Invoice $invoice, int $delaySeconds = 0): string
    {
        if (! self::isUnpaid($invoice)) {
            return 'paid';
        }
        if (! $invoice->customer?->phone) {
            return 'no_phone';
        }
        if (self::recentlyCharged($invoice)) {
            return 'recent';
        }

        $tenant = $invoice->tenant ?? TenantContext::current();
        $job = SendWhatsAppMessage::dispatch($tenant, $invoice->customer->phone, self::message($invoice));
        if ($delaySeconds > 0) {
            $job->delay(now()->addSeconds($delaySeconds));
        }
        $invoice->update(['manual_reminder_sent_at' => now()]);

        return 'sent';
    }

    /**
     * Todos os atrasados da loja (qualquer mês), um por cliente -- a atrasada
     * mais antiga de cada um --, só quem tem telefone e não foi cobrado agora há pouco.
     *
     * @return Collection<int, Invoice>
     */
    public static function overdueTargets(): Collection
    {
        return Invoice::query()->with('customer')
            ->where(fn ($q) => $q->where('status', 'atrasado')
                ->orWhere(fn ($q) => $q->where('status', 'pendente')->whereDate('due_date', '<', now()->toDateString())))
            ->orderBy('due_date')->get()
            ->filter(fn (Invoice $i) => $i->customer?->phone)
            ->groupBy('customer_id')
            ->map(fn ($group) => $group->first())
            ->reject(fn (Invoice $i) => self::recentlyCharged($i))
            ->values();
    }

    /** Manda pra todos os atrasados, espaçando as mensagens (cara de conversa, não de disparo em massa). */
    public static function chargeAllOverdue(): int
    {
        $delay = 0;
        $sent = 0;
        foreach (self::overdueTargets() as $invoice) {
            if (self::send($invoice, $delay) === 'sent') {
                $sent++;
                $delay += random_int(15, 35);
            }
        }

        return $sent;
    }
}
