<?php

namespace Tests\Feature;

use App\Livewire\Admin\DeliverySettings\Edit as DeliverySettingsEdit;
use App\Livewire\Admin\Orders\Index as OrdersIndex;
use App\Livewire\Admin\Products\Edit as ProductsEdit;
use App\Livewire\Admin\Products\Index as ProductsIndex;
use App\Models\Customer;
use App\Models\DeliverySetting;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Covers the lojista-facing side of the Catálogo module (Produtos, Pedidos,
 * Entrega) -- these screens had zero test coverage before this, unlike the
 * client-facing checkout flow already covered in CatalogModuleTest.
 */
class AdminCatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private function catalogTenantWithAdmin(): array
    {
        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'catalog']);
        $admin = User::factory()->admin($tenant)->create();
        TenantContext::set($tenant);

        return [$tenant, $admin];
    }

    // -- Products/Index -----------------------------------------------

    public function test_admin_can_add_a_new_product(): void
    {
        [, $admin] = $this->catalogTenantWithAdmin();

        Livewire::actingAs($admin, 'admin')
            ->test(ProductsIndex::class)
            ->set('newName', 'Óleo de argan 100ml')
            ->set('newPrice', '39.90')
            ->set('newStock', '10')
            ->call('addProduct');

        $product = Product::query()->where('name', 'Óleo de argan 100ml')->first();
        $this->assertNotNull($product);
        $this->assertSame(39.90, (float) $product->price);
        $this->assertSame(10, $product->stock_quantity);
        $this->assertTrue($product->active);
    }

    public function test_admin_can_toggle_product_active_status(): void
    {
        [, $admin] = $this->catalogTenantWithAdmin();
        $product = Product::create(['name' => 'Sabonete', 'price' => 10, 'stock_quantity' => 5, 'active' => true]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProductsIndex::class)
            ->call('toggleActive', $product->id);

        $this->assertFalse($product->fresh()->active);
    }

    public function test_admin_can_delete_a_product(): void
    {
        [, $admin] = $this->catalogTenantWithAdmin();
        $product = Product::create(['name' => 'Sabonete', 'price' => 10, 'stock_quantity' => 5, 'active' => true]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProductsIndex::class)
            ->call('deleteProduct', $product->id);

        $this->assertNull(Product::query()->find($product->id));
    }

    public function test_admin_can_reorder_products(): void
    {
        [, $admin] = $this->catalogTenantWithAdmin();
        $first = Product::create(['name' => 'Primeiro', 'price' => 10, 'stock_quantity' => 5, 'active' => true, 'position' => 0]);
        $second = Product::create(['name' => 'Segundo', 'price' => 10, 'stock_quantity' => 5, 'active' => true, 'position' => 1]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProductsIndex::class)
            ->call('moveUp', $second->id);

        $this->assertSame(0, $second->fresh()->position);
        $this->assertSame(1, $first->fresh()->position);
    }

    // -- Products/Edit --------------------------------------------------

    public function test_admin_can_update_product_details(): void
    {
        [, $admin] = $this->catalogTenantWithAdmin();
        $product = Product::create(['name' => 'Sabonete', 'price' => 10, 'stock_quantity' => 5, 'active' => true]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProductsEdit::class, ['product' => $product])
            ->set('name', 'Sabonete artesanal')
            ->set('description', 'Feito com óleos essenciais.')
            ->set('price', '18.50')
            ->set('stockQuantity', '12')
            ->call('save')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertSame('Sabonete artesanal', $product->name);
        $this->assertSame('Feito com óleos essenciais.', $product->description);
        $this->assertSame(18.50, (float) $product->price);
        $this->assertSame(12, $product->stock_quantity);
    }

    public function test_admin_can_upload_and_remove_a_product_photo(): void
    {
        Storage::fake('public');
        [, $admin] = $this->catalogTenantWithAdmin();
        $product = Product::create(['name' => 'Sabonete', 'price' => 10, 'stock_quantity' => 5, 'active' => true]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProductsEdit::class, ['product' => $product])
            ->set('photos.0', UploadedFile::fake()->image('capa.jpg'))
            ->call('save');

        $product->refresh();
        $this->assertNotNull($product->photo_path);
        Storage::disk('public')->assertExists($product->photo_path);

        Livewire::actingAs($admin, 'admin')
            ->test(ProductsEdit::class, ['product' => $product])
            ->call('removePhoto', 0);

        $this->assertNull($product->fresh()->photo_path);
    }

    public function test_admin_can_delete_product_from_edit_page(): void
    {
        [, $admin] = $this->catalogTenantWithAdmin();
        $product = Product::create(['name' => 'Sabonete', 'price' => 10, 'stock_quantity' => 5, 'active' => true]);

        Livewire::actingAs($admin, 'admin')
            ->test(ProductsEdit::class, ['product' => $product])
            ->call('deleteProduct')
            ->assertRedirect(route('admin.products.index'));

        $this->assertNull(Product::query()->find($product->id));
    }

    // -- Orders/Index -----------------------------------------------------

    public function test_admin_orders_index_lists_orders(): void
    {
        [, $admin] = $this->catalogTenantWithAdmin();
        $customer = Customer::create(['name' => 'Carlos', 'cpf' => '11122233344']);
        Order::create(['customer_id' => $customer->id, 'status' => 'novo', 'total_amount' => 50]);

        Livewire::actingAs($admin, 'admin')
            ->test(OrdersIndex::class)
            ->assertSee('Carlos')
            ->assertSee('R$ 50,00');
    }

    public function test_status_filter_narrows_the_orders_list(): void
    {
        [, $admin] = $this->catalogTenantWithAdmin();
        $customer = Customer::create(['name' => 'Carlos', 'cpf' => '11122233344']);
        Order::create(['customer_id' => $customer->id, 'status' => 'novo', 'total_amount' => 50]);
        Order::create(['customer_id' => $customer->id, 'status' => 'entregue', 'total_amount' => 70]);

        $component = Livewire::actingAs($admin, 'admin')
            ->test(OrdersIndex::class)
            ->assertViewHas('orders', fn ($orders) => $orders->count() === 2);

        $component->set('statusFilter', 'entregue')
            ->assertViewHas('orders', fn ($orders) => $orders->count() === 1 && $orders->first()->total_amount == 70);
    }

    // -- DeliverySettings/Edit --------------------------------------------

    public function test_admin_can_save_delivery_settings(): void
    {
        [, $admin] = $this->catalogTenantWithAdmin();

        Livewire::actingAs($admin, 'admin')
            ->test(DeliverySettingsEdit::class)
            ->set('schedule.mon.enabled', true)
            ->set('schedule.mon.open', '09:00')
            ->set('schedule.mon.close', '18:00')
            ->set('slotDurationMinutes', '90')
            ->set('capacityPerSlot', '2')
            ->call('save')
            ->assertHasNoErrors();

        $settings = DeliverySetting::query()->where('tenant_id', TenantContext::current()->id)->first();
        $this->assertSame(['09:00', '18:00'], $settings->working_hours['mon']);
        $this->assertSame(90, $settings->slot_duration_minutes);
        $this->assertSame(2, $settings->capacity_per_slot);
    }

    public function test_closing_time_before_opening_time_is_rejected(): void
    {
        [, $admin] = $this->catalogTenantWithAdmin();

        Livewire::actingAs($admin, 'admin')
            ->test(DeliverySettingsEdit::class)
            ->set('schedule.mon.enabled', true)
            ->set('schedule.mon.open', '18:00')
            ->set('schedule.mon.close', '09:00')
            ->call('save')
            ->assertHasErrors('schedule.mon.close');
    }
}
