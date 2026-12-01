<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Livewire\Admin\Customers\Show as CustomerShow;
use App\Livewire\Admin\WhatsAppSettings\Edit as WhatsAppSettings;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Comprovante de pagamento no WhatsApp + "Marcar como pago". */
class PaymentReceiptTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::factory()->create(['name' => 'Loja Ômega', 'subdomain' => 'lojaomega', 'trial_ends_at' => now()->addDays(10), 'asaas_webhook_token' => 'tok']);
        $this->tenant->modules()->create(['module_key' => 'invoicing']);
        TenantContext::set($this->tenant->fresh());
        $this->customer = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Maria Souza', 'phone' => '48999990000']);
    }

    private function invoice(array $attrs = []): Invoice
    {
        return Invoice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $this->customer->id, 'amount' => 150, 'status' => 'pendente', 'due_date' => now()->addDays(3), 'paid_at' => null, 'description' => 'Mensalidade', ...$attrs]);
    }

    private function webhook(string $chargeId): void
    {
        $this->postJson('http://lojaomega.ardesk.test/webhooks/asaas', [
            'event' => 'PAYMENT_RECEIVED',
            'payment' => ['id' => $chargeId, 'transactionReceiptUrl' => 'https://www.asaas.com/comprovantes/abc123'],
        ], ['asaas-access-token' => 'tok'])->assertOk();
    }

    public function test_asaas_payment_sends_receipt_once_with_official_link(): void
    {
        Bus::fake();
        $inv = $this->invoice(['asaas_charge_id' => 'pay_1']);

        $this->webhook('pay_1');
        $this->webhook('pay_1'); // Asaas repetindo o aviso

        $inv->refresh();
        $this->assertSame('pago', $inv->status);
        $this->assertSame('asaas', $inv->paid_via);
        $this->assertSame('https://www.asaas.com/comprovantes/abc123', $inv->receipt_url);
        $this->assertNotNull($inv->receipt_sent_at);
        Bus::assertDispatchedTimes(SendWhatsAppMessage::class, 1);
        Bus::assertDispatched(SendWhatsAppMessage::class, function ($job) {
            $msg = (fn () => $this->message)->call($job);

            return str_contains($msg, 'Maria') && str_contains($msg, 'R$ 150,00') && str_contains($msg, '(Mensalidade)')
                && str_contains($msg, 'Seu comprovante: https://www.asaas.com/comprovantes/abc123') && ! preg_match('/\{[a-z]+\}/', $msg);
        });
    }

    public function test_store_can_turn_receipts_off(): void
    {
        Bus::fake();
        $this->tenant->update(['payment_receipt_enabled' => false]);
        $this->invoice(['asaas_charge_id' => 'pay_2']);

        $this->webhook('pay_2');

        Bus::assertNotDispatched(SendWhatsAppMessage::class);
    }

    public function test_mark_paid_manually_sends_confirmation_without_link(): void
    {
        Bus::fake();
        $inv = $this->invoice();
        $admin = User::factory()->admin($this->tenant)->create();

        Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $this->customer])
            ->assertSee('Marcar como pago')
            ->call('markPaid', $inv->id)
            ->assertSee('Comprovante enviado no WhatsApp');

        $inv->refresh();
        $this->assertSame('pago', $inv->status);
        $this->assertSame('manual', $inv->paid_via);
        Bus::assertDispatched(SendWhatsAppMessage::class, fn ($job) => ! str_contains((fn () => $this->message)->call($job), 'comprovante:'));
    }

    public function test_mark_paid_also_settles_the_charge_in_asaas(): void
    {
        Bus::fake();
        $this->tenant->update(['asaas_api_key' => 'key', 'asaas_environment' => 'sandbox']);
        TenantContext::set($this->tenant->fresh());
        Http::fake(['api-sandbox.asaas.com/v3/payments/pay_3/receiveInCash' => Http::response(['id' => 'pay_3', 'status' => 'RECEIVED_IN_CASH'])]);
        $inv = $this->invoice(['asaas_charge_id' => 'pay_3']);
        $admin = User::factory()->admin($this->tenant)->create();

        Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $this->customer])->call('markPaid', $inv->id);

        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/payments/pay_3/receiveInCash') && $req['value'] == 150 && $req['notifyCustomer'] === false);
        $this->assertSame('pago', $inv->fresh()->status);
    }

    public function test_asaas_failure_keeps_invoice_open(): void
    {
        Bus::fake();
        $this->tenant->update(['asaas_api_key' => 'key', 'asaas_environment' => 'sandbox']);
        TenantContext::set($this->tenant->fresh());
        Http::fake(['*' => Http::response(['errors' => [['description' => 'Cobrança já recebida']]], 400)]);
        $inv = $this->invoice(['asaas_charge_id' => 'pay_4']);
        $admin = User::factory()->admin($this->tenant)->create();

        Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $this->customer])
            ->call('markPaid', $inv->id)->assertHasErrors('installmentAmount');

        $this->assertSame('pendente', $inv->fresh()->status);
        Bus::assertNotDispatched(SendWhatsAppMessage::class);
    }

    public function test_settings_preview_fills_every_token(): void
    {
        config(['services.evolution.url' => 'http://evo.test']);
        Http::fake(['*' => Http::response(['instance' => ['state' => 'close']])]);
        $admin = User::factory()->admin($this->tenant)->create();

        $c = Livewire::actingAs($admin, 'admin')->test(WhatsAppSettings::class)->assertSee('Comprovante de pagamento');
        $text = $c->instance()->previewPaymentReceiptMessage();
        $this->assertDoesNotMatchRegularExpression('/\{[a-z]+\}/', $text);
        $this->assertStringContainsString('Loja Ômega', $text);
        $this->assertStringContainsString('Seu comprovante:', $text);
    }
}
