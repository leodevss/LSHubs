<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DeliverySetting;
use App\Models\HubLink;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\DeliverySlotFinder;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Every checkout/status-change now attempts a WhatsApp notification;
        // fake the Evolution API so tests never make a real network call --
        // "close" (not connected) exercises WhatsAppNotifier's own tolerant
        // skip-and-log path without needing a real instance.
        Http::fake(['*/instance/connectionState/*' => Http::response(['instance' => ['state' => 'close']], 200)]);
    }

    private function catalogTenant(): Tenant
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'catalog']);

        return $tenant;
    }

    public function test_tenant_without_catalog_module_gets_404_everywhere(): void
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        $admin = User::factory()->admin($tenant)->create();

        $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin/produtos")
            ->assertNotFound();

        $this->actingAs($admin, 'admin')
            ->get("http://{$tenant->subdomain}.ardesk.test/admin/pedidos")
            ->assertNotFound();

        $this->get("http://{$tenant->subdomain}.ardesk.test/catalogo")
            ->assertNotFound();
    }

    public function test_pickup_checkout_flow_decrements_stock_and_creates_pending_invoice(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);

        $product = Product::create([
            'name' => 'Óleo de argan',
            'price' => 49.90,
            'stock_quantity' => 2,
            'active' => true,
        ]);

        $test = Livewire::test(\App\Livewire\Portal\Catalog\Index::class)
            ->call('addToCart', $product->id)
            ->call('addToCart', $product->id)
            ->assertSet('cart.'.$product->id, 2)
            ->call('checkout')
            ->assertSet('pendingCheckout', true)
            ->set('identifyName', 'Maria')
            ->set('identifyLastName', 'Souza')
            ->set('identifyPhone', '48999998888')
            ->set('identifyCpf', '12345678909')
            ->call('confirmIdentity')
            ->assertSet('step', 2)
            ->assertSet('fulfillmentMethod', 'retirada')
            ->call('continueToConfirmation')
            ->assertSet('step', 3)
            ->call('placeOrder');

        $test->assertHasNoErrors();

        $this->assertSame(0, $product->fresh()->stock_quantity);

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertSame('novo', $order->status);
        $this->assertSame('retirada', $order->fulfillment_method);
        $this->assertNull($order->scheduled_slot_starts_at);
        $this->assertSame(2, $order->items->sum('quantity'));
        $this->assertEquals(99.80, (float) $order->total_amount);

        $invoice = $order->invoice;
        $this->assertNotNull($invoice);
        $this->assertSame('pendente', $invoice->status);
        $this->assertEquals(99.80, (float) $invoice->amount);
    }

    public function test_delivery_checkout_flow_captures_slot_and_address_and_updates_customer_profile(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);

        DeliverySetting::create([
            'working_hours' => ['mon' => ['09:00', '18:00'], 'tue' => ['09:00', '18:00'], 'wed' => ['09:00', '18:00'], 'thu' => ['09:00', '18:00'], 'fri' => ['09:00', '18:00'], 'sat' => ['09:00', '18:00'], 'sun' => ['09:00', '18:00']],
            'slot_duration_minutes' => 120,
            'capacity_per_slot' => 1,
        ]);

        $product = Product::create(['name' => 'Vela', 'price' => 32, 'stock_quantity' => 3, 'active' => true]);

        $test = Livewire::test(\App\Livewire\Portal\Catalog\Index::class)
            ->call('addToCart', $product->id)
            ->call('checkout')
            ->set('identifyName', 'Joana')
            ->set('identifyLastName', 'Lima')
            ->set('identifyPhone', '48988887777')
            ->set('identifyCpf', '52998224725')
            ->call('confirmIdentity')
            ->assertSet('step', 2)
            ->call('selectFulfillmentMethod', 'entrega')
            ->assertSet('fulfillmentMethod', 'entrega');

        $slotsByDate = $test->viewData('slotsByDate');
        $this->assertNotEmpty($slotsByDate, 'Expected at least one available delivery slot.');
        $firstDate = array_key_first($slotsByDate);
        $firstSlot = $slotsByDate[$firstDate][0]['starts_at']->toDateTimeString();

        $test->set('selectedSlotStartsAt', $firstSlot)
            ->set('deliveryAddressLine', 'Rua das Flores')
            ->set('deliveryAddressNumber', '123')
            ->set('deliveryAddressNeighborhood', 'Centro')
            ->set('deliveryAddressCity', 'Florianópolis')
            ->set('deliveryAddressState', 'SC')
            ->set('deliveryAddressZip', '88000-000')
            ->call('continueToConfirmation')
            ->assertSet('step', 3)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame('entrega', $order->fulfillment_method);
        $this->assertNotNull($order->scheduled_slot_starts_at);
        $this->assertSame('Rua das Flores', $order->delivery_address_line);
        $this->assertSame('Centro', $order->delivery_address_neighborhood);

        $customer = Customer::where('cpf', '52998224725')->first();
        $this->assertSame('Rua das Flores', $customer->address_line);
        $this->assertSame('88000-000', $customer->address_zip);
    }

    public function test_delivery_slot_finder_respects_capacity(): void
    {
        $tenant = Tenant::factory()->create();
        TenantContext::set($tenant);

        $settings = DeliverySetting::create([
            'working_hours' => ['mon' => ['09:00', '18:00'], 'tue' => ['09:00', '18:00'], 'wed' => ['09:00', '18:00'], 'thu' => ['09:00', '18:00'], 'fri' => ['09:00', '18:00'], 'sat' => ['09:00', '18:00'], 'sun' => ['09:00', '18:00']],
            'slot_duration_minutes' => 120,
            'capacity_per_slot' => 1,
        ]);

        $finder = new DeliverySlotFinder;
        $slotsByDate = $finder->availableSlots($settings);
        $this->assertNotEmpty($slotsByDate);
        $firstDate = array_key_first($slotsByDate);
        $firstSlot = $slotsByDate[$firstDate][0];

        $customer = Customer::create(['name' => 'Cliente', 'cpf' => '11111111111']);
        Order::create([
            'customer_id' => $customer->id, 'status' => 'novo', 'total_amount' => 10,
            'fulfillment_method' => 'entrega',
            'scheduled_slot_starts_at' => $firstSlot['starts_at'], 'scheduled_slot_ends_at' => $firstSlot['ends_at'],
        ]);

        // capacity_per_slot is 1 and it's already taken -- that exact slot must no longer appear.
        $slotsAfter = $finder->availableSlots($settings);
        $stillThere = collect($slotsAfter[$firstDate] ?? [])
            ->contains(fn ($slot) => $slot['starts_at']->equalTo($firstSlot['starts_at']));
        $this->assertFalse($stillThere, 'A slot at full capacity should not be offered again.');
    }

    public function test_delivery_option_disabled_without_delivery_settings_configured(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);

        Product::create(['name' => 'Sabonete', 'price' => 10, 'stock_quantity' => 5, 'active' => true]);

        $test = Livewire::test(\App\Livewire\Portal\Catalog\Index::class);
        $this->assertFalse($test->viewData('deliveryAvailable'));
    }

    public function test_checkout_rejects_more_quantity_than_available_stock(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);

        $product = Product::create(['name' => 'Item raro', 'price' => 10, 'stock_quantity' => 1, 'active' => true]);

        Livewire::test(\App\Livewire\Portal\Catalog\Index::class)
            ->call('addToCart', $product->id)
            ->assertSet('cart.'.$product->id, 1)
            ->call('addToCart', $product->id) // second add should be a no-op, stock is 1
            ->assertSet('cart.'.$product->id, 1);
    }

    public function test_asaas_webhook_marks_order_invoice_as_paid(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);

        $customer = Customer::create(['name' => 'Ana', 'cpf' => '98765432100']);

        $order = Order::create(['customer_id' => $customer->id, 'status' => 'novo', 'total_amount' => 30]);
        $invoice = Invoice::create([
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'amount' => 30,
            'due_date' => now(),
            'status' => 'pendente',
            'asaas_charge_id' => 'pay_test123',
        ]);
        $order->update(['invoice_id' => $invoice->id]);
        $tenant->update(['asaas_webhook_token' => 'test-token']);

        $this->postJson("http://{$tenant->subdomain}.ardesk.test/webhooks/asaas", [
            'event' => 'PAYMENT_CONFIRMED',
            'payment' => ['id' => 'pay_test123'],
        ], ['asaas-access-token' => 'test-token'])->assertNoContent(200);

        $this->assertSame('pago', $invoice->fresh()->status);
        $this->assertSame('pago', $order->fresh()->invoice->status);
    }

    public function test_cancelling_order_restores_stock(): void
    {
        $tenant = $this->catalogTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $product = Product::create(['name' => 'Sabonete', 'price' => 15, 'stock_quantity' => 3, 'active' => true]);
        $customer = Customer::create(['name' => 'Carlos', 'cpf' => '11122233344']);
        $order = Order::create(['customer_id' => $customer->id, 'status' => 'novo', 'total_amount' => 30]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'quantity' => 2, 'unit_price' => 15, 'position' => 0,
        ]);
        $product->decrement('stock_quantity', 2); // simulate what checkout already did

        Livewire::actingAs($admin, 'admin')
            ->test(\App\Livewire\Admin\Orders\Show::class, ['order' => $order])
            ->set('status', 'cancelado')
            ->call('save');

        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertSame('cancelado', $order->fresh()->status);
    }

    public function test_catalog_button_shows_on_hub_only_when_module_active_with_custom_copy(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);
        HubLink::create(['type' => 'catalog', 'enabled' => true, 'label' => 'Nossa Lojinha', 'description' => 'Produtos artesanais', 'position' => 0]);

        $response = $this->get("http://{$tenant->subdomain}.ardesk.test/");
        $response->assertOk();
        $response->assertSee('Nossa Lojinha');
        $response->assertSee('Produtos artesanais');

        $withoutCatalog = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantContext::set($withoutCatalog);
        HubLink::create(['tenant_id' => $withoutCatalog->id, 'type' => 'catalog', 'enabled' => true, 'position' => 0]);

        $response2 = $this->get("http://{$withoutCatalog->subdomain}.ardesk.test/");
        $response2->assertOk();
        $response2->assertDontSee('Catálogo');
    }

    public function test_clicking_a_product_opens_detail_modal_with_description_and_lets_adding_to_cart(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);

        $product = Product::create([
            'name' => 'Creme Hidratante',
            'description' => 'Textura leve, absorção rápida.',
            'price' => 39.90,
            'stock_quantity' => 5,
            'active' => true,
        ]);

        Livewire::test(\App\Livewire\Portal\Catalog\Index::class)
            ->assertDontSee('Textura leve, absorção rápida.')
            ->call('viewProduct', $product->id)
            ->assertSet('viewingProductId', $product->id)
            ->assertSee('Textura leve, absorção rápida.')
            ->call('addToCart', $product->id)
            ->assertSet('cart.'.$product->id, 1)
            ->call('closeProductModal')
            ->assertSet('viewingProductId', null);
    }

    public function test_placing_order_sends_whatsapp_confirmation(): void
    {
        Log::spy();

        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);

        $product = Product::create(['name' => 'Creme', 'price' => 20, 'stock_quantity' => 5, 'active' => true]);

        Livewire::test(\App\Livewire\Portal\Catalog\Index::class)
            ->call('addToCart', $product->id)
            ->call('checkout')
            ->set('identifyName', 'Paula')
            ->set('identifyLastName', 'Rocha')
            ->set('identifyPhone', '48999991111')
            ->set('identifyCpf', '87641837030')
            ->call('confirmIdentity')
            ->call('continueToConfirmation')
            ->call('placeOrder');

        Log::shouldHaveReceived('info')->withArgs(function ($text, $context) {
            return str_contains($text, 'não conectado')
                && str_contains($context['message'], 'Olá, Paula! Seu pedido foi confirmado: 1 item(ns), total R$ 20,00.')
                && $context['to'] === '48999991111';
        })->once();
    }

    public function test_changing_order_status_sends_whatsapp_notification(): void
    {
        Log::spy();

        $tenant = $this->catalogTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $customer = Customer::create(['name' => 'Bruno Alves', 'cpf' => '22233344455', 'phone' => '48988882222']);
        $order = Order::create([
            'customer_id' => $customer->id, 'status' => 'novo', 'total_amount' => 50,
            'fulfillment_method' => 'retirada',
        ]);

        Livewire::actingAs($admin, 'admin')
            ->test(\App\Livewire\Admin\Orders\Show::class, ['order' => $order])
            ->set('status', 'pronto')
            ->call('save');

        Log::shouldHaveReceived('info')->withArgs(function ($text, $context) {
            return str_contains($context['message'], 'Olá, Bruno! Seu pedido está pronto! Pode vir retirar quando quiser.')
                && $context['to'] === '48988882222';
        })->once();
    }

    public function test_customer_can_view_their_orders_list_and_detail(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);

        $customer = Customer::create(['name' => 'Renata', 'cpf' => '33344455566']);
        $order = Order::create([
            'customer_id' => $customer->id, 'status' => 'preparando', 'total_amount' => 40,
            'fulfillment_method' => 'retirada',
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_name' => 'Creme', 'quantity' => 1, 'unit_price' => 40, 'position' => 0]);

        $this->actingAs($customer, 'portal')
            ->get("http://{$tenant->subdomain}.ardesk.test/pedidos")
            ->assertOk()
            ->assertSee('Retirada');

        $this->actingAs($customer, 'portal')
            ->get("http://{$tenant->subdomain}.ardesk.test/pedidos/{$order->id}")
            ->assertOk()
            ->assertSee('Preparando');
    }
}
