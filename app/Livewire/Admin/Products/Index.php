<?php

namespace App\Livewire\Admin\Products;

use App\Models\Product;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public string $newName = '';

    public string $newPrice = '';

    public string $newStock = '0';

    /** Persisted in the URL (?q=) so a search is shareable/bookmarkable. */
    #[Url(as: 'q')]
    public string $search = '';

    /** Filtro: todos | ativos | inativos | esgotados. */
    #[Url(as: 'filtro')]
    public string $status = 'todos';

    /** Ordenação: ordem (do catálogo) | nome | preco | estoque. */
    #[Url(as: 'ordem')]
    public string $sort = 'ordem';

    /** Carregamento aos poucos: cresce conforme a pessoa rola a página. */
    public int $perPage = 24;

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('catalog'), 404);
    }

    /** A new search term always starts back on page 1 -- otherwise "page 3"
     *  from a previous, longer list could land on an empty page. */
    public function updatedSearch(): void
    {
        $this->perPage = 24;
    }

    public function updatedStatus(): void
    {
        $this->perPage = 24;
    }

    public function updatedSort(): void
    {
        $this->perPage = 24;
    }

    public function loadMore(): void
    {
        $this->perPage += 24;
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

    /**
     * Photo files aren't cascade-deleted at the DB level (they live on disk,
     * not in the products table) -- Edit\Products already cleans these up
     * when replacing/removing a photo there, this is the same cleanup for
     * the "delete straight from the list" path.
     */
    public function deleteProduct(int $id): void
    {
        $product = Product::query()->find($id);

        if (! $product) {
            return;
        }

        foreach (['photo_path', 'photo_path_2', 'photo_path_3'] as $column) {
            if ($product->{$column}) {
                Storage::disk('public')->delete([$product->{$column}, Product::thumbPathFor($product->{$column})]);
            }
        }

        $product->delete();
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
        $base = Product::query()
            ->when($this->search, fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'));

        $filtered = (clone $base)
            ->when($this->status === 'ativos', fn ($q) => $q->where('active', true))
            ->when($this->status === 'inativos', fn ($q) => $q->where('active', false))
            ->when($this->status === 'esgotados', fn ($q) => $q->where('stock_quantity', '<=', 0));

        $sorted = match ($this->sort) {
            'nome' => $filtered->orderBy('name'),
            'preco' => $filtered->orderBy('price'),
            'estoque' => $filtered->orderBy('stock_quantity'),
            default => $filtered->orderBy('position'),
        };

        $total = (clone $sorted)->count();

        return view('livewire.admin.products.index', [
            'totalCount' => Product::query()->count(),
            'counts' => [
                'todos' => (clone $base)->count(),
                'ativos' => (clone $base)->where('active', true)->count(),
                'inativos' => (clone $base)->where('active', false)->count(),
                'esgotados' => (clone $base)->where('stock_quantity', '<=', 0)->count(),
            ],
            'products' => $sorted->limit($this->perPage)->get(),
            'hasMore' => $total > $this->perPage,
            'filteredTotal' => $total,
        ]);
    }
}
