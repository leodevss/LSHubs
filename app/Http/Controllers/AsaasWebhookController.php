<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\Invoice;
use App\Support\WhatsAppVoice;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Receives payment events from Asaas. Reached as a normal tenant request
 * (POST to the lojista's own subdomain), so ResolveTenant has already bound
 * the right Tenant by Host before this runs -- no tenant id in the URL.
 */
class AsaasWebhookController extends Controller
{
    private const PAID_EVENTS = ['PAYMENT_CONFIRMED', 'PAYMENT_RECEIVED'];

    public function handle(Request $request): Response
    {
        $tenant = TenantContext::current();

        // Per Asaas's own guidance: never skip this check, and never accept
        // a call with no token configured -- that would mean anyone could
        // POST a fake "paid" event for any invoice.
        $expected = $tenant->asaas_webhook_token;

        if (! $expected || $request->header('asaas-access-token') !== $expected) {
            return response()->noContent(403);
        }

        $event = $request->input('event');
        $chargeId = $request->input('payment.id');

        if (in_array($event, self::PAID_EVENTS, true) && $chargeId) {
            $invoices = Invoice::query()->with('customer')
                ->where('asaas_charge_id', $chargeId)
                ->where('status', '!=', 'pago')
                ->get();

            $receiptUrl = $request->input('payment.transactionReceiptUrl');

            foreach ($invoices as $invoice) {
                $invoice->update([
                    'status' => 'pago',
                    'paid_at' => now(),
                    'paid_via' => 'asaas',
                    'receipt_url' => is_string($receiptUrl) && str_starts_with($receiptUrl, 'https://') ? mb_substr($receiptUrl, 0, 500) : null,
                ]);
                // Comprovante pro cliente no WhatsApp (uma vez só, mesmo se o Asaas repetir o aviso).
                \App\Support\PaymentReceipt::send($invoice);
                AdminNotification::notify('payment',
                    'Pagamento recebido: R$ '.number_format((float) $invoice->amount, 2, ',', '.'),
                    $invoice->customer ? WhatsAppVoice::firstName((string) $invoice->customer->name).' pagou'.($invoice->description ? ' · '.$invoice->description : '') : null,
                    $invoice->customer ? route('admin.customers.show', $invoice->customer, false) : route('admin.invoices.index', [], false));
            }
        }

        // Asaas retries (and eventually disables) a webhook that doesn't
        // answer 2xx, so acknowledge every recognized delivery -- including
        // event types we don't act on -- rather than only the ones we handle.
        return response()->noContent(200);
    }
}
