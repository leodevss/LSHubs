<?php

namespace App\Livewire\Admin\Products;

use App\Models\Product;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public string $newName = '';

    public string $newPrice = '';

    public string $newStock = '0';

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('catalog'), 404);
    }

    public function addProduct(): void
    {
        $this->validate([
            'newName' => ['required', 'string', 'max:255'],
            'newPrice' => ['required', 'numeric', 'min:0'],
            'newStock' => ['required', 'integer', 'min:0'],
        ], [], [
            'newName' => 'nome',
            'newPrice' => 'preço',
            'newStock' => 'estoque',
        ]);

        $product = Product::query()->create([
            'name' => $this->newName,
            'price' => (float) $this->newPrice,
            'stock_quantity' => (int) $this->newStock,
            'active' => true,
            'position' => Product::query()->count(),
        ]);

        $this->reset('newName', 'newPrice', 'newStock');
        $this->newStock = '0';

        $this->redirectRoute('admin.products.edit', $product, navigate: true);
    }

    public function toggleActive(int $id): void
    {
        $product = Product::query()->find($id);
        $product?->update(['active' => ! $product->active]);
    }

    public function deleteProduct(int $id): void
    {
        Product::query()->where('id', $id)->delete();
    }

    public function moveUp(int $id): void
    {
        $this->swapWithNeighbor($id, -1);
    }

    public function moveDown(int $id): void
    {
        $this->swapWithNeighbor($id, 1);
    }

    private function swapWithNeighbor(int $id, int $direction): void
    {
        $products = Product::query()->orderBy('position')->get();
        $index = $products->search(fn (Product $product) => $product->id === $id);
        $neighborIndex = $index + $direction;

        if ($index === false || ! $products->has($neighborIndex)) {
            return;
        }

        $current = $products[$index];
        $neighbor = $products[$neighborIndex];

        [$currentPosition, $neighborPosition] = [$current->position, $neighbor->position];
        $current->update(['position' => $neighborPosition]);
        $neighbor->update(['position' => $currentPosition]);
    }

    public function render()
    {
        return view('livewire.admin.products.index', [
            'products' => Product::query()->orderBy('position')->get(),
        ]);
    }
}
