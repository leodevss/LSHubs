<?php

namespace Tests\Feature;

use App\Livewire\Portal\Catalog\Index as CatalogIndex;
use App\Models\DeliverySetting;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Distance-based delivery fee: opt-in (needs both a store coordinate and fee
 * tiers configured), calculated from a Google Maps link the customer pastes
 * at checkout -- reuses GoogleMapsLink::resolve(), the same mechanism
 * already used to capture a tenant's own store location.
 */
class CatalogDeliveryFeeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            '*/instance/connectionState/*' => Http::response(['instance' => ['state' => 'close']], 200),
            // GoogleMapsLink::resolve() extracts coordinates straight from
            // the URL string (no redirect happens under Http::fake), so the
            // response body itself doesn't matter here.
            'https://www.google.com/maps/*' => Http::response('', 200),
        ]);
    }

    private function tenantWithDelivery(array $tenantOverrides = []): Tenant
    {
        $tenant = Tenant::factory()->create(array_merge([
            'trial_ends_at' => now()->addDays(7),
            'latitude' => -27.0,
            'longitude' => -48.0,
        ], $tenantOverrides));

        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'catalog']);

        return $tenant;
    }

    private function fullWeekWorkingHours(): array
    {
        return collect(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])
            ->mapWithKeys(fn ($day) => [$day => ['09:00', '18:00']])
            ->all();
    }

    public function test_delivery_fee_is_added_when_address_falls_within_a_tier(): void
    {
        $tenant = $this->tenantWithDelivery();
        TenantContext::set($tenant);

        DeliverySetting::create([
            'working_hours' => $this->fullWeekWorkingHours(),
            'slot_duration_minutes' => 120,
            'capacity_per_slot' => 1,
            // ~0.02 degrees of latitude ≈ 2.2km, well inside the first tier.
            'delivery_fee_tiers' => [
                ['up_to_km' => 3, 'fee' => 5.00],
                ['up_to_km' => 10, 'fee' => 12.00],
            ],
        ]);

        $product = Product::create(['name' => 'Vela', 'price' => 32, 'stock_quantity' => 3, 'active' => true]);

        $test = Livewire::test(CatalogIndex::class)
            ->call('addToCart', $product->id)
            ->call('checkout')
            ->set('identifyName', 'Joana')
            ->set('identifyLastName', 'Lima')
            ->set('identifyPhone', '48988887777')
            ->set('identifyCpf', '52998224725')
            ->call('confirmIdentity')
            ->call('selectFulfillmentMethod', 'entrega');

        $slotsByDate = $test->viewData('slotsByDate');
        $firstDate = array_key_first($slotsByDate);
        $firstSlot = $slotsByDate[$firstDate][0]['starts_at']->toDateTimeString();

        $test->set('selectedSlotStartsAt', $firstSlot)
            ->set('deliveryAddressLine', 'Rua das Flores')
            ->set('deliveryAddressNumber', '123')
            ->set('deliveryAddressNeighborhood', 'Centro')
            ->set('deliveryAddressCity', 'Florianópolis')
            ->set('deliveryAddressState', 'SC')
            ->set('deliveryAddressZip', '88000-000')
            ->set('deliveryMapsUrl', 'https://www.google.com/maps/place/Cliente/@-27.02,-48.0,17z')
            ->call('continueToConfirmation')
            ->assertHasNoErrors()
            ->assertSet('step', 3)
            ->assertSet('deliveryFee', 5.0)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame(5.0, (float) $order->delivery_fee);
        $this->assertNotNull($order->delivery_distance_km);
        $this->assertLessThan(3, (float) $order->delivery_distance_km);
        $this->assertSame(32.0 + 5.0, (float) $order->total_amount);
        $this->assertSame(32.0 + 5.0, (float) $order->invoice->amount);
    }

    public function test_device_geolocation_computes_fee_without_a_maps_link(): void
    {
        $tenant = $this->tenantWithDelivery();
        TenantContext::set($tenant);

        DeliverySetting::create([
            'working_hours' => $this->fullWeekWorkingHours(),
            'slot_duration_minutes' => 120,
            'capacity_per_slot' => 1,
            'delivery_fee_tiers' => [
                ['up_to_km' => 3, 'fee' => 5.00],
                ['up_to_km' => 10, 'fee' => 12.00],
            ],
        ]);

        $product = Product::create(['name' => 'Vela', 'price' => 32, 'stock_quantity' => 3, 'active' => true]);

        $test = Livewire::test(CatalogIndex::class)
            ->call('addToCart', $product->id)
            ->call('checkout')
            ->set('identifyName', 'Joana')
            ->set('identifyLastName', 'Lima')
            ->set('identifyPhone', '48988887777')
            ->set('identifyCpf', '52998224725')
            ->call('confirmIdentity')
            ->call('selectFulfillmentMethod', 'entrega')
            // Mirrors what the browser's geolocation prompt calls once the
            // customer grants permission -- no HTTP call, no maps link.
            ->call('useDeviceLocation', -27.02, -48.0)
            ->assertSet('deliveryFee', 5.0)
            ->assertSet('deliveryMapsUrl', '');

        $slotsByDate = $test->viewData('slotsByDate');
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
            ->assertHasNoErrors()
            ->assertSet('step', 3)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame(5.0, (float) $order->delivery_fee);
    }

    public function test_address_beyond_the_last_tier_is_rejected(): void
    {
        $tenant = $this->tenantWithDelivery();
        TenantContext::set($tenant);

        DeliverySetting::create([
            'working_hours' => $this->fullWeekWorkingHours(),
            'slot_duration_minutes' => 120,
            'capacity_per_slot' => 1,
            'delivery_fee_tiers' => [
                ['up_to_km' => 3, 'fee' => 5.00],
                ['up_to_km' => 10, 'fee' => 12.00],
            ],
        ]);

        $product = Product::create(['name' => 'Vela', 'price' => 32, 'stock_quantity' => 3, 'active' => true]);

        $test = Livewire::test(CatalogIndex::class)
            ->call('addToCart', $product->id)
            ->call('checkout')
            ->set('identifyName', 'Joana')
            ->set('identifyLastName', 'Lima')
            ->set('identifyPhone', '48988887777')
            ->set('identifyCpf', '52998224725')
            ->call('confirmIdentity')
            ->call('selectFulfillmentMethod', 'entrega');

        $slotsByDate = $test->viewData('slotsByDate');
        $firstDate = array_key_first($slotsByDate);
        $firstSlot = $slotsByDate[$firstDate][0]['starts_at']->toDateTimeString();

        // ~0.5 degrees of latitude away ≈ 55km, well past the 10km radius.
        $test->set('selectedSlotStartsAt', $firstSlot)
            ->set('deliveryAddressLine', 'Rua Distante')
            ->set('deliveryAddressNumber', '1')
            ->set('deliveryAddressNeighborhood', 'Longe')
            ->set('deliveryAddressCity', 'Outra Cidade')
            ->set('deliveryAddressState', 'SC')
            ->set('deliveryAddressZip', '88000-000')
            ->set('deliveryMapsUrl', 'https://www.google.com/maps/place/Cliente/@-27.5,-48.0,17z')
            ->call('continueToConfirmation')
            ->assertHasErrors('deliveryMapsUrl')
            ->assertSet('step', 2);

        $this->assertSame(0, Order::count());
    }

    public function test_delivery_fee_stays_zero_when_customer_does_not_share_a_location(): void
    {
        $tenant = $this->tenantWithDelivery();
        TenantContext::set($tenant);

        DeliverySetting::create([
            'working_hours' => $this->fullWeekWorkingHours(),
            'slot_duration_minutes' => 120,
            'capacity_per_slot' => 1,
            'delivery_fee_tiers' => [
                ['up_to_km' => 3, 'fee' => 5.00],
            ],
        ]);

        $product = Product::create(['name' => 'Vela', 'price' => 32, 'stock_quantity' => 3, 'active' => true]);

        $test = Livewire::test(CatalogIndex::class)
            ->call('addToCart', $product->id)
            ->call('checkout')
            ->set('identifyName', 'Joana')
            ->set('identifyLastName', 'Lima')
            ->set('identifyPhone', '48988887777')
            ->set('identifyCpf', '52998224725')
            ->call('confirmIdentity')
            ->call('selectFulfillmentMethod', 'entrega');

        $slotsByDate = $test->viewData('slotsByDate');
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
            ->assertHasNoErrors()
            ->assertSet('step', 3)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame(0.0, (float) $order->delivery_fee);
        $this->assertSame(32.0, (float) $order->total_amount);
    }

    public function test_delivery_fee_stays_zero_when_store_has_no_fee_tiers_configured(): void
    {
        // Backward compatibility: tenants already using delivery today, who
        // never touch this new feature, keep charging R$0 for delivery.
        $tenant = $this->tenantWithDelivery();
        TenantContext::set($tenant);

        DeliverySetting::create([
            'working_hours' => $this->fullWeekWorkingHours(),
            'slot_duration_minutes' => 120,
            'capacity_per_slot' => 1,
            'delivery_fee_tiers' => null,
        ]);

        $product = Product::create(['name' => 'Vela', 'price' => 32, 'stock_quantity' => 3, 'active' => true]);

        $test = Livewire::test(CatalogIndex::class)
            ->call('addToCart', $product->id)
            ->call('checkout')
            ->set('identifyName', 'Joana')
            ->set('identifyLastName', 'Lima')
            ->set('identifyPhone', '48988887777')
            ->set('identifyCpf', '52998224725')
            ->call('confirmIdentity')
            ->call('selectFulfillmentMethod', 'entrega');

        $slotsByDate = $test->viewData('slotsByDate');
        $firstDate = array_key_first($slotsByDate);
        $firstSlot = $slotsByDate[$firstDate][0]['starts_at']->toDateTimeString();

        $test->set('selectedSlotStartsAt', $firstSlot)
            ->set('deliveryAddressLine', 'Rua das Flores')
            ->set('deliveryAddressNumber', '123')
            ->set('deliveryAddressNeighborhood', 'Centro')
            ->set('deliveryAddressCity', 'Florianópolis')
            ->set('deliveryAddressState', 'SC')
            ->set('deliveryAddressZip', '88000-000')
            ->set('deliveryMapsUrl', 'https://www.google.com/maps/place/Cliente/@-27.02,-48.0,17z')
            ->call('continueToConfirmation')
            ->assertHasNoErrors()
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame(0.0, (float) $order->delivery_fee);
    }
}
