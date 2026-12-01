<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Receives payment events from LewSoft's OWN Asaas account (the LSHubs
 * subscription itself). Unlike AsaasWebhookController, this isn't reached on
 * a tenant subdomain -- it lives on the bare base domain, since it's not
 * tied to any one tenant's Asaas account. The tenant is identified by
 * externalReference (set to the tenant id when the charge was created --
 * see PlatformBillingClient::createCharge).
 */
class PlatformAsaasWebhookController extends Controller
{
    private const PAID_EVENTS = ['PAYMENT_CONFIRMED', 'PAYMENT_RECEIVED'];

    public function handle(Request $request): Response
    {
        $expected = config('services.platform_asaas.webhook_token');

        if (! $expected || $request->header('asaas-access-token') !== $expected) {
            return response()->noContent(403);
        }

        $event = $request->input('event');
        // "12" = mensal (30 dias); "12:anual" = anual (365 dias).
        [$tenantId, $cycle] = array_pad(explode(':', (string) $request->input('payment.externalReference'), 2), 2, 'mensal');
        $days = $cycle === 'anual' ? 365 : 30;

        if (in_array($event, self::PAID_EVENTS, true) && ctype_digit($tenantId)) {
            TenantContext::runWithoutTenant(function () use ($tenantId, $days) {
                $tenant = Tenant::find((int) $tenantId);
                $tenant?->update([
                    // Stacks on top of whatever's left, so paying a few days
                    // early doesn't shorten the next cycle.
                    'subscription_active_until' => now()->max($tenant->subscription_active_until ?? now())->addDays($days),
                ]);

                $tenant?->grantReferralRewardIfEligible();
            });
        }

        return response()->noContent(200);
    }
}
