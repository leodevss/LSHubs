<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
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
            Invoice::query()
                ->where('asaas_charge_id', $chargeId)
                ->where('status', '!=', 'pago')
                ->update(['status' => 'pago', 'paid_at' => now()]);
        }

        // Asaas retries (and eventually disables) a webhook that doesn't
        // answer 2xx, so acknowledge every recognized delivery -- including
        // event types we don't act on -- rather than only the ones we handle.
        return response()->noContent(200);
    }
}
