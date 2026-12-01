<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class YearlyBillingTest extends TestCase
{
    use RefreshDatabase;

    private function paid(string $reference): void
    {
        config(['services.platform_asaas.webhook_token' => 'tok']);
        $this->postJson('http://ardesk.test/webhooks/platform-asaas', [
            'event' => 'PAYMENT_RECEIVED',
            'payment' => ['externalReference' => $reference],
        ], ['asaas-access-token' => 'tok'])->assertOk();
    }

    public function test_yearly_payment_unlocks_365_days_and_monthly_30(): void
    {
        $yearly = Tenant::factory()->create(['subscription_active_until' => null]);
        $monthly = Tenant::factory()->create(['subscription_active_until' => null]);

        $this->paid($yearly->id.':anual');
        $this->paid((string) $monthly->id);

        TenantContext::runWithoutTenant(function () use ($yearly, $monthly) {
            $this->assertTrue($yearly->fresh()->subscription_active_until->isSameDay(now()->addDays(365)));
            $this->assertTrue($monthly->fresh()->subscription_active_until->isSameDay(now()->addDays(30)));
        });
    }

    public function test_yearly_charge_is_ten_months_and_tagged_as_yearly(): void
    {
        $tenant = Tenant::factory()->create(['document_number' => '12345678000199']);
        TenantContext::set($tenant);
        $tenant->modules()->create(['module_key' => 'scheduling']);
        $tenant->modules()->create(['module_key' => 'catalog']);
        Http::fake([
            '*/customers*' => Http::response(['data' => [['id' => 'cus_1']], 'id' => 'cus_1']),
            '*/payments' => Http::response(['id' => 'pay_1', 'invoiceUrl' => 'https://asaas.test/i/pay_1']),
        ]);

        app(\App\Support\PlatformBillingClient::class)->createCharge($tenant->fresh(), $tenant->fresh()->yearlyPrice(), 'anual');

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/payments')
            && (float) $r['value'] === 1299.0
            && $r['externalReference'] === $tenant->id.':anual');
    }
}
