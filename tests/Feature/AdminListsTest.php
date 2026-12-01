<?php

namespace Tests\Feature;

use App\Livewire\Admin\Customers\Index as CustomersIndex;
use App\Livewire\Admin\Orders\Index as OrdersIndex;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminListsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7), 'catalog_show_prices' => true]);
        foreach (['invoicing', 'catalog'] as $m) {
            TenantModule::create(['tenant_id' => $this->tenant->id, 'module_key' => $m]);
        }
        TenantContext::set($this->tenant->fresh());
        $this->actingAs(User::factory()->admin($this->tenant)->create(), 'admin');
    }

    public function test_customers_search_filters_and_overdue_badge(): void
    {
        $ana = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Ana Devedora', 'cpf' => '52998224725', 'phone' => '48999990001']);
        Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Bruno Inativo', 'active' => false]);
        Customer::factory()->count(40)->create(['tenant_id' => $this->tenant->id]);
        Invoice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $ana->id, 'amount' => 250, 'status' => 'atrasado', 'due_date' => now()->subDays(9)]);

        Livewire::test(CustomersIndex::class)
            ->assertViewHas('customers', fn ($c) => $c->count() === 30)
            ->assertViewHas('hasMore', true)
            ->call('loadMore')
            ->assertViewHas('customers', fn ($c) => $c->count() === 42)
            ->set('status', 'devendo')
            ->assertSee('Ana Devedora')
            ->assertSee('R$ 250,00 em atraso')
            ->assertViewHas('customers', fn ($c) => $c->count() === 1)
            ->set('status', 'inativos')
            ->assertSee('Bruno Inativo')
            ->set('status', 'todos')->set('search', '529.982')
            ->assertViewHas('customers', fn ($c) => $c->count() === 1 && $c->first()->is($ana))
            ->set('search', '99999-0001')
            ->assertViewHas('customers', fn ($c) => $c->count() === 1);
    }

    public function test_orders_search_by_number_and_status_counts(): void
    {
        $c = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Carlos Pedido']);
        $orders = collect(['novo', 'novo', 'entregue'])->map(fn ($s) => Order::query()->create(['customer_id' => $c->id, 'status' => $s, 'total_amount' => 100, 'fulfillment_method' => 'retirada']));

        Livewire::test(OrdersIndex::class)
            ->assertViewHas('counts', fn ($counts) => $counts['todos'] === 3 && $counts['novo'] === 2 && $counts['entregue'] === 1)
            ->assertSee('Carlos Pedido')
            ->call('setStatusFilter', 'entregue')
            ->assertViewHas('orders', fn ($o) => $o->count() === 1)
            ->call('setStatusFilter', 'todos')
            ->set('search', '#'.$orders[1]->id)
            ->assertViewHas('orders', fn ($o) => $o->count() === 1 && $o->first()->id === $orders[1]->id);
    }
}
