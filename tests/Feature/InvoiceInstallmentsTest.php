<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Livewire\Admin\Customers\Show as CustomerShow;
use App\Livewire\Admin\Invoices\Index as InvoicesIndex;
use App\Livewire\Admin\WhatsAppSettings\Edit as WhatsAppSettingsEdit;
use App\Livewire\Portal\Invoices\Index as PortalInvoicesIndex;
use App\Livewire\Portal\Invoices\Show as PortalInvoicesShow;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cobre a área de cobrança/parcelamento, que não tinha nenhum teste antes
 * dessa feature (venda avulsa com N parcelas, agrupadas e rotuladas).
 */
class InvoiceInstallmentsTest extends TestCase
{
    use RefreshDatabase;

    private function invoicingTenant(): Tenant
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'invoicing']);

        return $tenant;
    }

    public function test_generate_sale_with_one_installment_creates_a_single_ungrouped_invoice(): void
    {
        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Ana', 'cpf' => '52998224725']);

        Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])
            ->set('saleDescription', 'Conserto da geladeira')
            ->set('saleTotalAmount', '250')
            ->set('saleInstallmentCount', 1)
            ->set('saleFirstDueDate', now()->addDays(5)->format('Y-m-d'))
            ->call('generateSale')
            ->assertHasNoErrors();

        $invoice = $customer->invoices()->sole();
        $this->assertEquals(250, (float) $invoice->amount);
        $this->assertSame('Conserto da geladeira', $invoice->description);
        $this->assertNull($invoice->installment_group_id);
        $this->assertFalse($invoice->isInstallmentPlan());
        $this->assertNull($invoice->installmentLabel());
    }

    public function test_generate_sale_splits_total_into_installments_with_remainder_on_the_last_one(): void
    {
        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Bruno', 'cpf' => '11144477735']);

        $firstDue = now()->addDays(5)->format('Y-m-d');

        Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])
            ->set('saleDescription', 'Ar-condicionado Split 12000 BTU + instalação')
            ->set('saleTotalAmount', '1000')
            ->set('saleInstallmentCount', 3)
            ->set('saleFirstDueDate', $firstDue)
            ->call('generateSale')
            ->assertHasNoErrors();

        $invoices = $customer->invoices()->orderBy('installment_number')->get();

        $this->assertCount(3, $invoices);
        // R$1000 / 3 não fecha exato -- o resto de 1 centavo vai pra última
        // parcela, e a soma tem que bater com o total original, sem sobrar
        // nem faltar 1 centavo em lugar nenhum.
        $this->assertEquals(333.33, (float) $invoices[0]->amount);
        $this->assertEquals(333.33, (float) $invoices[1]->amount);
        $this->assertEquals(333.34, (float) $invoices[2]->amount);
        $this->assertEquals(1000.0, (float) $invoices->sum('amount'));

        $this->assertSame(1, $invoices[0]->installment_number);
        $this->assertSame(3, $invoices[0]->installment_total);
        $this->assertSame('Parcela 1/3', $invoices[0]->installmentLabel());
        $this->assertSame('Parcela 3/3', $invoices[2]->installmentLabel());

        // Todas as parcelas compartilham o mesmo grupo e a mesma descrição.
        $groupIds = $invoices->pluck('installment_group_id')->unique();
        $this->assertCount(1, $groupIds);
        $this->assertNotNull($groupIds->first());
        $this->assertTrue($invoices->every(fn (Invoice $i) => $i->description === 'Ar-condicionado Split 12000 BTU + instalação'));

        // Vencimentos mensais a partir da primeira parcela.
        $this->assertSame($firstDue, $invoices[0]->due_date->format('Y-m-d'));
        $this->assertSame(now()->addDays(5)->addMonthNoOverflow()->format('Y-m-d'), $invoices[1]->due_date->format('Y-m-d'));
    }

    public function test_installment_preview_matches_what_generate_sale_actually_creates(): void
    {
        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Carla', 'cpf' => '93541134780']);

        $component = Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])
            ->set('saleTotalAmount', '100')
            ->set('saleInstallmentCount', 3)
            ->set('saleFirstDueDate', now()->addDays(5)->format('Y-m-d'));

        $preview = $component->instance()->installmentPreview();

        $this->assertCount(3, $preview);
        $this->assertEqualsWithDelta(33.33, $preview[0]['amount'], 0.001);
        $this->assertEqualsWithDelta(33.33, $preview[1]['amount'], 0.001);
        $this->assertEqualsWithDelta(33.34, $preview[2]['amount'], 0.001);
    }

    public function test_generating_charges_tracks_which_batch_was_just_created_so_it_opens_by_default(): void
    {
        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Fernanda', 'cpf' => '32165498700']);

        // Uma cobrança avulsa já existente antes -- não devia abrir sozinha
        // quando um lote NOVO é gerado depois.
        $oldInvoice = Invoice::create([
            'customer_id' => $customer->id,
            'amount' => 80,
            'due_date' => now()->addMonth(),
            'status' => 'pendente',
        ]);

        $component = Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])
            ->set('saleDescription', 'Revisão')
            ->set('saleTotalAmount', '300')
            ->set('saleInstallmentCount', 3)
            ->set('saleFirstDueDate', now()->addDays(5)->format('Y-m-d'))
            ->call('generateSale')
            ->assertHasNoErrors();

        $novoInvoice = $customer->invoices()->where('description', 'Revisão')->first();
        $groupId = $novoInvoice->installment_group_id;

        $this->assertNotNull($groupId);
        $component->assertSet('justGeneratedGroupId', $groupId);

        // Só o lote novo (que é um grupo de 3 parcelas) tem esse acordeão pra
        // abrir sozinho -- a cobrança avulsa antiga é uma linha solta, sem
        // acordeão nenhum, então não tem "aberto"/"fechado" pra ela.
        $html = $component->html();
        $this->assertSame(1, substr_count($html, 'x-data="{ open: true }"'));
        $this->assertStringContainsString((string) $oldInvoice->id, $html);
    }

    public function test_generate_installments_for_a_contract_also_groups_and_labels_the_batch(): void
    {
        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Diego', 'cpf' => '39053344705']);

        Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])
            ->set('installmentAmount', '150')
            ->set('installmentCount', 4)
            ->set('firstInstallmentDueDate', now()->addDays(3)->format('Y-m-d'))
            ->call('generateInstallments')
            ->assertHasNoErrors();

        $invoices = $customer->invoices()->orderBy('installment_number')->get();
        $this->assertCount(4, $invoices);
        $this->assertSame('Parcela 1/4', $invoices[0]->installmentLabel());
        $this->assertSame('Mensalidade', $invoices[0]->description);
    }

    public function test_asaas_charge_includes_description_and_installment_label(): void
    {
        $tenant = $this->invoicingTenant();
        $tenant->update(['asaas_api_key' => 'test-key', 'asaas_environment' => 'sandbox']);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Elis', 'cpf' => '01234567890']);

        Http::fake([
            'api-sandbox.asaas.com/v3/customers' => Http::response(['id' => 'cus_123'], 200),
            'api-sandbox.asaas.com/v3/payments' => Http::response(['id' => 'pay_123', 'bankSlipUrl' => 'https://x', 'invoiceUrl' => 'https://y'], 200),
        ]);

        Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])
            ->set('saleDescription', 'Ar-condicionado Split')
            ->set('saleTotalAmount', '600')
            ->set('saleInstallmentCount', 2)
            ->set('saleFirstDueDate', now()->addDays(5)->format('Y-m-d'))
            ->call('generateSale')
            ->assertHasNoErrors();

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api-sandbox.asaas.com/v3/payments'
                && str_contains($request['description'], 'Ar-condicionado Split')
                && (str_contains($request['description'], 'Parcela 1/2') || str_contains($request['description'], 'Parcela 2/2'));
        });

        $this->assertSame(2, $customer->invoices()->whereNotNull('asaas_charge_id')->count());
    }

    public function test_admin_invoices_index_shows_monthly_totals_and_filters_by_status(): void
    {
        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Fábio', 'cpf' => '15350946056']);

        Invoice::create(['customer_id' => $customer->id, 'amount' => 100, 'due_date' => now(), 'status' => 'pago']);
        Invoice::create(['customer_id' => $customer->id, 'amount' => 200, 'due_date' => now(), 'status' => 'pendente']);
        Invoice::create(['customer_id' => $customer->id, 'amount' => 50, 'due_date' => now(), 'status' => 'atrasado']);

        $component = Livewire::actingAs($admin, 'admin')->test(InvoicesIndex::class);
        $html = $component->html();

        $this->assertStringContainsString('R$ 350,00', $html); // total
        $this->assertStringContainsString('R$ 100,00', $html); // recebido
        $this->assertStringContainsString('R$ 50,00', $html);  // atrasado

        $component->set('status', 'pago');
        $this->assertStringContainsString('Fábio', $component->html());

        $component->set('status', 'atrasado')->set('search', 'não existe ninguém');
        $this->assertStringNotContainsString('Fábio', $component->html());
    }

    public function test_portal_shows_installment_context_across_the_whole_plan(): void
    {
        $tenant = $this->invoicingTenant();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Gustavo', 'cpf' => '87654321000']);

        $groupId = (string) Str::uuid();
        $invoices = collect(range(1, 3))->map(fn (int $n) => Invoice::create([
            'customer_id' => $customer->id,
            'amount' => 333.33,
            'description' => 'Ar-condicionado Split',
            'due_date' => now()->addMonthsNoOverflow($n),
            'status' => 'pendente',
            'installment_group_id' => $groupId,
            'installment_number' => $n,
            'installment_total' => 3,
        ]));

        $indexHtml = Livewire::actingAs($customer, 'portal')->test(PortalInvoicesIndex::class)->html();
        $this->assertStringContainsString('Parcela 1/3', $indexHtml);

        $showHtml = Livewire::actingAs($customer, 'portal')->test(PortalInvoicesShow::class, ['invoice' => $invoices[1]])->html();
        $this->assertStringContainsString('Parcela 2/3', $showHtml);
        $this->assertStringContainsString('Ar-condicionado Split', $showHtml);
        // As outras duas parcelas do mesmo plano também aparecem, não só a atual.
        $this->assertStringContainsString('Parcela 1/3', $showHtml);
        $this->assertStringContainsString('Parcela 3/3', $showHtml);
    }

    /** SendWhatsAppMessage's constructor args are `private readonly`, no getters -- reflection to peek at what a faked dispatch actually carried. */
    private function jobProperty(SendWhatsAppMessage $job, string $property): mixed
    {
        $reflected = new \ReflectionProperty($job, $property);
        $reflected->setAccessible(true);

        return $reflected->getValue($job);
    }

    public function test_generating_installments_sends_exactly_one_whatsapp_notification_for_the_whole_batch(): void
    {
        Bus::fake();

        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Ana Souza', 'cpf' => '52998224725', 'phone' => '48999990000']);

        Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])
            ->set('installmentAmount', '150')
            ->set('installmentCount', 6)
            ->set('firstInstallmentDueDate', now()->addDays(5)->format('Y-m-d'))
            ->set('billingType', 'UNDEFINED')
            ->call('generateInstallments')
            ->assertHasNoErrors();

        // Uma mensagem só pro lote inteiro, não uma por parcela -- 6 cobranças
        // geradas de uma vez não podem virar 6 WhatsApp separados.
        Bus::assertDispatchedTimes(SendWhatsAppMessage::class, 1);
        Bus::assertDispatched(function (SendWhatsAppMessage $job) {
            return str_contains($this->jobProperty($job, 'message'), '6 cobrança')
                && str_contains($this->jobProperty($job, 'message'), 'Mensalidade')
                && $this->jobProperty($job, 'toPhone') === '48999990000';
        });
    }

    public function test_generating_a_sale_sends_a_whatsapp_notification_mentioning_the_description(): void
    {
        Bus::fake();

        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Bruno Lima', 'cpf' => '11144477735', 'phone' => '48988887777']);

        Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])
            ->set('saleDescription', 'Conserto da geladeira')
            ->set('saleTotalAmount', '250')
            ->set('saleInstallmentCount', 1)
            ->set('saleFirstDueDate', now()->addDays(5)->format('Y-m-d'))
            ->call('generateSale')
            ->assertHasNoErrors();

        Bus::assertDispatchedTimes(SendWhatsAppMessage::class, 1);
        Bus::assertDispatched(function (SendWhatsAppMessage $job) {
            return str_contains($this->jobProperty($job, 'message'), 'Conserto da geladeira')
                && $this->jobProperty($job, 'toPhone') === '48988887777';
        });
    }

    public function test_no_whatsapp_notification_is_sent_when_customer_has_no_phone_on_file(): void
    {
        Bus::fake();

        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);
        $customer = Customer::create(['name' => 'Sem Telefone', 'cpf' => '87654321000', 'phone' => null]);

        Livewire::actingAs($admin, 'admin')->test(CustomerShow::class, ['customer' => $customer])
            ->set('saleDescription', 'Serviço qualquer')
            ->set('saleTotalAmount', '100')
            ->set('saleInstallmentCount', 1)
            ->set('saleFirstDueDate', now()->addDays(5)->format('Y-m-d'))
            ->call('generateSale')
            ->assertHasNoErrors();

        Bus::assertNotDispatched(SendWhatsAppMessage::class);
    }

    public function test_lojista_can_customize_the_invoice_generated_message(): void
    {
        Http::fake(['*/instance/connectionState/*' => Http::response(['instance' => ['state' => 'close']], 200)]);

        $tenant = $this->invoicingTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        Livewire::actingAs($admin, 'admin')->test(WhatsAppSettingsEdit::class)
            ->set('invoiceGeneratedMessage', 'Fala {nome}! {quantidade} cobrança(s) de {descricao} te esperando: {link}')
            ->call('saveInvoiceGeneratedMessage')
            ->assertHasNoErrors();

        $this->assertSame(
            'Fala {nome}! {quantidade} cobrança(s) de {descricao} te esperando: {link}',
            $tenant->refresh()->invoice_generated_message
        );

        // Restaurar padrão limpa a customização (volta a usar o default).
        Livewire::actingAs($admin, 'admin')->test(WhatsAppSettingsEdit::class)
            ->call('resetInvoiceGeneratedMessage');

        $this->assertNull($tenant->refresh()->invoice_generated_message);
    }
}
