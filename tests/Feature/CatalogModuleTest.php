<?php

namespace Tests\Feature;

use App\Livewire\Admin\Orders\Show;
use App\Livewire\Admin\Products\Edit;
use App\Livewire\Portal\Catalog\Index;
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

        $test = Livewire::test(Index::class)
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

    public function test_checkout_without_asaas_shows_a_whatsapp_button_when_tenant_has_a_number(): void
    {
        $tenant = $this->catalogTenant();
        $tenant->update(['whatsapp_sender_number' => '5548999998888']);
        TenantContext::set($tenant);

        $product = Product::create(['name' => 'Óleo de argan', 'price' => 49.90, 'stock_quantity' => 2, 'active' => true]);

        $html = Livewire::test(Index::class)
            ->call('addToCart', $product->id)
            ->call('checkout')
            ->set('identifyName', 'Maria')
            ->set('identifyLastName', 'Souza')
            ->set('identifyPhone', '48999998888')
            ->set('identifyCpf', '12345678909')
            ->call('confirmIdentity')
            ->call('continueToConfirmation')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->html();

        $order = Order::first();

        $this->assertStringContainsString('Finalizar no WhatsApp', $html);
        $this->assertStringContainsString('https://wa.me/5548999998888', $html);
        $this->assertStringContainsString('pedido%20%23'.$order->id, $html);
        $this->assertStringNotContainsString('O lojista vai combinar o pagamento com você.', $html);
    }

    public function test_checkout_without_asaas_or_whatsapp_falls_back_to_plain_text(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);

        $product = Product::create(['name' => 'Óleo de argan', 'price' => 49.90, 'stock_quantity' => 2, 'active' => true]);

        $html = Livewire::test(Index::class)
            ->call('addToCart', $product->id)
            ->call('checkout')
            ->set('identifyName', 'Maria')
            ->set('identifyLastName', 'Souza')
            ->set('identifyPhone', '48999998888')
            ->set('identifyCpf', '12345678909')
            ->call('confirmIdentity')
            ->call('continueToConfirmation')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->html();

        $this->assertStringContainsString('O lojista vai combinar o pagamento com você.', $html);
        $this->assertStringNotContainsString('Finalizar no WhatsApp', $html);
    }

    public function test_product_card_and_modal_show_a_direct_whatsapp_buy_link_when_tenant_has_a_number(): void
    {
        $tenant = $this->catalogTenant();
        $tenant->update(['whatsapp_sender_number' => '5548999998888']);
        TenantContext::set($tenant);

        $product = Product::create(['name' => 'iPhone 15 128GB', 'price' => 4999.00, 'stock_quantity' => 5, 'active' => true]);

        // Loja com carrinho: o cartão fica limpo (só o "+"); o link direto do
        // WhatsApp fica na janela do produto.
        $modalHtml = Livewire::test(Index::class)
            ->call('viewProduct', $product->id)
            ->html();
        $this->assertStringContainsString('Comprar no WhatsApp', $modalHtml);
        $this->assertStringContainsString('https://wa.me/5548999998888', $modalHtml);
        $this->assertStringContainsString('iPhone%2015%20128GB', $modalHtml);
    }

    public function test_product_card_hides_the_whatsapp_buy_link_without_a_tenant_number(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);

        Product::create(['name' => 'iPhone 15 128GB', 'price' => 4999.00, 'stock_quantity' => 5, 'active' => true]);

        $html = Livewire::test(Index::class)->html();
        $this->assertStringNotContainsString('Comprar no WhatsApp', $html);
    }

    public function test_hide_price_product_shows_sob_consulta_and_only_a_whatsapp_link(): void
    {
        $tenant = $this->catalogTenant();
        $tenant->update(['whatsapp_sender_number' => '5548999998888']);
        TenantContext::set($tenant);

        $product = Product::create([
            'name' => 'iPhone 12 usado',
            'price' => 1800.00,
            'hide_price' => true,
            'stock_quantity' => 1,
            'active' => true,
        ]);

        $html = Livewire::test(Index::class)->html();

        $this->assertStringContainsString('Sob consulta', $html);
        $this->assertStringContainsString('Saiba mais', $html);
        $this->assertStringContainsString('Gostaria%20de%20saber%20o%20pre%C3%A7o', $html);
        $this->assertStringNotContainsString('R$ 1.800,00', $html);
        $this->assertStringNotContainsString('wire:click="addToCart('.$product->id.')"', $html);
    }

    public function test_adding_a_hide_price_product_to_cart_is_rejected_server_side(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);

        $product = Product::create(['name' => 'iPhone 12 usado', 'price' => 1800.00, 'hide_price' => true, 'stock_quantity' => 1, 'active' => true]);

        Livewire::test(Index::class)
            ->call('addToCart', $product->id)
            ->assertNotSet('cart.'.$product->id, 1);
    }

    public function test_admin_can_toggle_hide_price_on_a_product(): void
    {
        $tenant = $this->catalogTenant();
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        $product = Product::create(['name' => 'iPhone 12 usado', 'price' => 1800.00, 'stock_quantity' => 1, 'active' => true])->fresh();

        Livewire::actingAs($admin, 'admin')
            ->test(Edit::class, ['product' => $product])
            ->assertSet('hidePrice', false)
            ->set('hidePrice', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue($product->fresh()->hide_price);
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

        $test = Livewire::test(Index::class)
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
            ->set('deliveryComplement', 'Apto 302, Bloco B')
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
        $this->assertSame('Apto 302, Bloco B', $order->delivery_complement);
        $this->assertSame('Centro', $order->delivery_address_neighborhood);

        $customer = Customer::where('cpf', '52998224725')->first();
        $this->assertSame('Rua das Flores', $customer->address_line);
        $this->assertSame('Apto 302, Bloco B', $customer->complemento);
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

        $test = Livewire::test(Index::class);
        $this->assertFalse($test->viewData('deliveryAvailable'));
    }

    public function test_checkout_rejects_more_quantity_than_available_stock(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);

        $product = Product::create(['name' => 'Item raro', 'price' => 10, 'stock_quantity' => 1, 'active' => true]);

        Livewire::test(Index::class)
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
            ->test(Show::class, ['order' => $order])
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

        Livewire::test(Index::class)
            ->assertDontSee('Textura leve, absorção rápida')
            ->call('viewProduct', $product->id)
            ->assertSet('viewingProductId', $product->id)
            ->assertSee('Textura leve, absorção rápida') // descrição vira etiqueta, sem o ponto final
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

        Livewire::test(Index::class)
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
                && str_contains($context['message'], ', Paula! Tudo bem? Aqui é o Léo')
                && str_contains($context['message'], 'foi confirmado: 1 item(ns), total de *R$ 20,00*.')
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
            ->test(Show::class, ['order' => $order])
            ->set('status', 'pronto')
            ->call('save');

        Log::shouldHaveReceived('info')->withArgs(function ($text, $context) {
            return str_contains($context['message'], ', Bruno! Tudo bem? Aqui é o Léo')
                && str_contains($context['message'], 'Seu pedido está pronto! Pode vir retirar quando quiser.')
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

    public function test_ask_leo_for_the_ideal_air_conditioner_shows_only_for_btu_products(): void
    {
        $tenant = $this->catalogTenant();
        TenantContext::set($tenant);
        Product::create(['name' => 'Ventilador de teto', 'price' => 299, 'stock_quantity' => 3, 'active' => true]);

        Livewire::test(Index::class)->assertDontSee('Qual é o ideal pro seu ambiente?');

        Product::create(['name' => 'Ar Split 12000 Btus Inverter', 'price' => 2499, 'stock_quantity' => 2, 'active' => true]);
        Product::create(['name' => 'Ar Split 9.000 BTUs', 'price' => 1899, 'hide_price' => true, 'stock_quantity' => 0, 'active' => true]);

        $html = Livewire::test(Index::class)
            ->assertSee('Qual é o ideal pro seu ambiente?')
            ->assertViewHas('climateProducts', fn ($list) => $list->count() === 2
                && $list->firstWhere('btu', 12000)['inverter'] === true
                && $list->firstWhere('btu', 9000)['price'] === null
                && $list->firstWhere('btu', 9000)['soldOut'] === true)
            ->html();

        // Some da vitrine enquanto o cliente busca/filtra.
        Livewire::test(Index::class)->set('search', 'split')->assertDontSee('Qual é o ideal pro seu ambiente?');
    }
}
