<?php

namespace Tests\Feature;

use App\Livewire\Admin\Products\Index;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminProductsListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDays(7)]);
        TenantModule::create(['tenant_id' => $tenant->id, 'module_key' => 'catalog']);
        TenantContext::set($tenant->fresh());
        $this->actingAs(User::factory()->admin($tenant)->create(), 'admin');

        foreach (range(1, 30) as $i) {
            Product::create(['name' => "Produto {$i}", 'price' => $i * 10, 'stock_quantity' => $i % 5 === 0 ? 0 : $i, 'active' => $i !== 3, 'position' => $i]);
        }
    }

    public function test_filters_counts_and_load_more(): void
    {
        Livewire::test(Index::class)
            ->assertViewHas('counts', ['todos' => 30, 'ativos' => 29, 'inativos' => 1, 'esgotados' => 6])
            ->assertViewHas('products', fn ($p) => $p->count() === 24)
            ->assertViewHas('hasMore', true)
            ->call('loadMore')
            ->assertViewHas('products', fn ($p) => $p->count() === 30)
            ->assertViewHas('hasMore', false)
            ->set('status', 'esgotados')
            ->assertViewHas('products', fn ($p) => $p->count() === 6 && $p->every(fn ($x) => $x->stock_quantity === 0))
            ->set('status', 'inativos')
            ->assertSee('Produto 3')
            ->set('status', 'todos')->set('sort', 'preco')
            ->assertViewHas('products', fn ($p) => $p->first()->name === 'Produto 1')
            ->set('search', 'Produto 2')
            ->assertViewHas('products', fn ($p) => $p->every(fn ($x) => str_contains($x->name, 'Produto 2')));
    }

    public function test_toggle_hides_product_from_catalog(): void
    {
        $product = Product::query()->where('name', 'Produto 1')->first();

        Livewire::test(Index::class)->call('toggleActive', $product->id);

        $this->assertFalse($product->fresh()->active);
    }
}
