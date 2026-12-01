<?php

namespace Tests\Feature;

use App\Livewire\Portal\Dashboard;
use App\Livewire\Portal\Invoices\Index as PortalInvoicesIndex;
use App\Livewire\Portal\Invoices\Show as PortalInvoicesShow;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class PortalInvoicePixTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7), 'asaas_api_key' => 'key', 'asaas_environment' => 'sandbox']);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'invoicing']);
        TenantContext::set($tenant->fresh());
        $this->customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Leonardo Souza']);
        $this->invoice = Invoice::factory()->create([
            'tenant_id' => $tenant->id, 'customer_id' => $this->customer->id, 'amount' => 189.90, 'status' => 'atrasado',
            'due_date' => now()->subDays(5), 'description' => 'Mensalidade', 'asaas_charge_id' => 'pay_123',
            'asaas_payment_link' => 'https://asaas.test/i/pay_123', 'asaas_boleto_url' => 'https://asaas.test/b/pay_123',
        ]);
    }

    public function test_pix_copy_and_paste_is_loaded_once_and_cached(): void
    {
        Http::fake(['*asaas.com/*pixQrCode' => Http::response(['payload' => '00020126PIXCOPIAECOLA', 'encodedImage' => 'iVBORw0KGgo=', 'expirationDate' => '2026-12-01'])]);

        Livewire::actingAs($this->customer, 'portal')->test(PortalInvoicesShow::class, ['invoice' => $this->invoice])
            ->assertSee('Gerando o PIX')
            ->call('loadPix')
            ->assertSee('Copiar código PIX')
            ->assertSee('00020126PIXCOPIAECOLA')
            ->assertSee('Atrasada')
            ->assertSee('há 5 dias');

        $this->assertStringContainsString('00020126PIXCOPIAECOLA', $this->invoice->fresh()->asaas_pix_qrcode);

        // Segunda visita: usa o que ficou guardado, sem chamar o Asaas de novo.
        Livewire::actingAs($this->customer, 'portal')->test(PortalInvoicesShow::class, ['invoice' => $this->invoice->fresh()])->call('loadPix')->assertSee('Copiar código PIX');
        Http::assertSentCount(1);
    }

    public function test_without_pix_the_page_still_offers_boleto_and_payment_link(): void
    {
        Http::fake(['*' => Http::response(['errors' => [['description' => 'sem pix']]], 400)]);

        Livewire::actingAs($this->customer, 'portal')->test(PortalInvoicesShow::class, ['invoice' => $this->invoice])
            ->call('loadPix')
            ->assertDontSee('Copiar código PIX')
            ->assertSee('Boleto (PDF)')
            ->assertSee('Pagar agora');
    }

    public function test_list_and_home_highlight_the_overdue_invoice_with_a_pay_button(): void
    {
        Livewire::actingAs($this->customer, 'portal')->test(PortalInvoicesIndex::class)
            ->assertSee('Pagar a atrasada')
            ->assertSee('Atrasada há 5 dias');

        Livewire::actingAs($this->customer, 'portal')->test(Dashboard::class)
            ->assertSee('Cobrança atrasada')
            ->assertSee('189,90');
    }
}
