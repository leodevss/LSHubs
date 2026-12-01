<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Invoices\Index as InvoicesIndex;
use App\Livewire\Admin\NotificationBell;
use App\Models\AdminNotification;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Models\User;
use App\Support\SetupProgress;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

/** Sininho de avisos, "Cobrar no WhatsApp" e a barra de baixo do painel. */
class AdminBellAndChargeTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::factory()->create(['name' => 'Loja Beta', 'subdomain' => 'lojabeta', 'trial_ends_at' => now()->addDays(10), 'asaas_webhook_token' => 'tok']);
        $this->tenant->modules()->create(['module_key' => 'invoicing']);
        TenantContext::set($this->tenant->fresh());
        $this->admin = User::factory()->admin($this->tenant)->create();
    }

    private function whatsappOn(): void
    {
        config(['services.evolution.url' => 'http://evo.test']);
        Cache::put(SetupProgress::whatsappCacheKey($this->tenant), true, 60);
    }

    private function invoice(Customer $c, string $status, int $days, float $amount = 150): Invoice
    {
        return Invoice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $c->id, 'status' => $status, 'due_date' => now()->addDays($days), 'amount' => $amount, 'paid_at' => null]);
    }

    public function test_charge_customer_sends_overdue_message_once(): void
    {
        Bus::fake();
        $this->whatsappOn();
        $c = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Joana Lima', 'phone' => '48999990000']);
        $late = $this->invoice($c, 'atrasado', -10);
        $this->invoice($c, 'pendente', 5);

        $test = Livewire::actingAs($this->admin, 'admin')->test(InvoicesIndex::class)
            ->call('chargeCustomer', $c->id)
            ->assertSee('mandou a cobrança pro Joana');

        Bus::assertDispatched(SendWhatsAppMessage::class, fn ($job) => true);
        $this->assertNotNull($late->fresh()->manual_reminder_sent_at);

        $test->call('chargeCustomer', $c->id)->assertSee('já foi cobrado');
        Bus::assertDispatchedTimes(SendWhatsAppMessage::class, 1);
    }

    public function test_charge_message_uses_overdue_text(): void
    {
        $c = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Joana Lima', 'phone' => '48999990000']);
        $msg = \App\Support\InvoiceCharger::message($this->invoice($c, 'atrasado', -10, 89.9));

        $this->assertStringContainsString('Joana', $msg);
        $this->assertStringContainsString('89,90', $msg);
        $this->assertStringContainsString('ainda está em aberto', $msg);
        $this->assertDoesNotMatchRegularExpression('/\{[a-z]+\}/', $msg);
    }

    public function test_charge_needs_whatsapp_connected(): void
    {
        Bus::fake();
        config(['services.evolution.url' => null]);
        $c = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => '48999990000']);
        $this->invoice($c, 'atrasado', -3);

        Livewire::actingAs($this->admin, 'admin')->test(InvoicesIndex::class)
            ->call('chargeCustomer', $c->id)
            ->assertSee('Conecte o WhatsApp');
        Bus::assertNotDispatched(SendWhatsAppMessage::class);
    }

    public function test_charge_all_overdue_one_message_per_customer(): void
    {
        Bus::fake();
        $this->whatsappOn();
        $a = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => '48911110000']);
        $b = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => '48922220000']);
        $noPhone = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => null]);
        $this->invoice($a, 'atrasado', -40);
        $this->invoice($a, 'atrasado', -10);
        $this->invoice($b, 'pendente', -2); // venceu e ainda não virou "atrasado"
        $this->invoice($noPhone, 'atrasado', -5);
        $this->invoice($b, 'pendente', 10);

        Livewire::actingAs($this->admin, 'admin')->test(InvoicesIndex::class)
            ->assertSee('Cobrar atrasados (2)')
            ->call('chargeAllOverdue')
            ->assertSee('vai cobrar 2 clientes');

        Bus::assertDispatchedTimes(SendWhatsAppMessage::class, 2);
    }

    public function test_bell_lists_unread_and_marks_read(): void
    {
        AdminNotification::notify('payment', 'Pagamento recebido: R$ 150,00', 'Joana pagou', '/admin/invoices');
        AdminNotification::notify('review', 'Avaliação nova', null, null);

        $bell = Livewire::actingAs($this->admin, 'admin')->test(NotificationBell::class)
            ->assertSee('Pagamento recebido: R$ 150,00')
            ->assertSee('2 novos');

        $bell->call('markAllRead')->assertDontSee('2 novos');
        $this->assertSame(0, AdminNotification::query()->whereNull('read_at')->count());
    }

    public function test_bell_rings_only_for_orders_and_appointments(): void
    {
        $bell = Livewire::actingAs($this->admin, 'admin')->test(NotificationBell::class);

        AdminNotification::notify('review', 'Avaliação nova');
        $bell->call('check')->assertNotDispatched('admin-ding');

        AdminNotification::notify('order', 'Pedido novo de Ana');
        $bell->call('check')->assertDispatched('admin-ding');
    }

    public function test_bell_is_per_store(): void
    {
        AdminNotification::notify('order', 'Pedido da Loja Beta');
        $other = Tenant::factory()->create(['trial_ends_at' => now()->addDays(5)]);
        TenantContext::set($other);

        $this->assertSame(0, AdminNotification::query()->count());
    }

    public function test_asaas_payment_creates_a_notification(): void
    {
        $c = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Joana Lima']);
        $inv = $this->invoice($c, 'pendente', 3, 200);
        $inv->update(['asaas_charge_id' => 'pay_123']);

        $this->postJson('http://lojabeta.ardesk.test/webhooks/asaas', ['event' => 'PAYMENT_RECEIVED', 'payment' => ['id' => 'pay_123']], ['asaas-access-token' => 'tok'])->assertOk();

        $this->assertSame('pago', $inv->fresh()->status);
        $n = AdminNotification::query()->sole();
        $this->assertSame('payment', $n->type);
        $this->assertStringContainsString('200,00', $n->title);
        $this->assertStringContainsString('Joana pagou', $n->body);
    }

    public function test_admin_layout_has_bell_and_bottom_nav(): void
    {
        $this->actingAs($this->admin, 'admin')->get('http://lojabeta.ardesk.test/admin')
            ->assertOk()
            ->assertSee('aria-label="Atalhos"', false)
            ->assertSee('Cobranças')
            ->assertSee('Mais');
    }
}
