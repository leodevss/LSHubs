<?php

namespace App\Support;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Invoice;

/**
 * Comprovante de pagamento no WhatsApp: "Recebemos seu pagamento de R$ 150,00
 * (Mensalidade) em 15/11. Muito obrigado! Seu comprovante: <link>". Sai quando
 * a cobrança é paga pelo Asaas (com o comprovante oficial dele) ou marcada
 * como paga no painel (sem link). Uma vez só por cobrança.
 */
class PaymentReceipt
{
    /** @return 'sent'|'disabled'|'no_phone'|'already'|'not_paid' */
    public static function send(Invoice $invoice): string
    {
        $invoice->loadMissing(['customer', 'tenant']);
        $tenant = $invoice->tenant ?? TenantContext::current();

        if ($invoice->status !== 'pago') {
            return 'not_paid';
        }
        if (! $tenant || ! $tenant->payment_receipt_enabled) {
            return 'disabled';
        }
        if ($invoice->receipt_sent_at) {
            return 'already';
        }
        if (! $invoice->customer?->phone) {
            return 'no_phone';
        }

        SendWhatsAppMessage::dispatch($tenant, $invoice->customer->phone, self::message($invoice));
        $invoice->update(['receipt_sent_at' => now()]);

        return 'sent';
    }

    public static function message(Invoice $invoice): string
    {
        $tenant = $invoice->tenant ?? TenantContext::current();

        return $tenant->renderPaymentReceiptMessage([
            'nome' => (string) $invoice->customer?->name,
            'valor' => number_format((float) $invoice->amount, 2, ',', '.'),
            'data' => ($invoice->paid_at ?? now())->format('d/m'),
            'descricao' => collect([$invoice->description, $invoice->installmentLabel()])->filter()->implode(' · '),
            'comprovante' => $invoice->receipt_url,
        ]);
    }
}
