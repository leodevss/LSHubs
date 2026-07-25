<?php

namespace App\Livewire\Admin\Products;

use App\Models\Product;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class Edit extends Component
{
    use WithFileUploads;

    private const PHOTO_COLUMNS = ['photo_path', 'photo_path_2', 'photo_path_3'];

    public Product $product;

    public string $name = '';

    public string $description = '';

    public string $price = '';

    public string $stockQuantity = '';

    public bool $active = true;

    /** @var array<int, mixed> up to 3 pending uploads, one per slot, not yet saved. */
    public array $photos = [null, null, null];

    /** @var array<int, ?string> current saved photo URL per slot. */
    public array $currentPhotoUrls = [];

    public function mount(Product $product): void
    {
        abort_unless(TenantContext::current()->hasModule('catalog'), 404);

        $this->product = $product;
        $this->name = $product->name;
        $this->description = (string) $product->description;
        $this->price = (string) $product->price;
        $this->stockQuantity = (string) $product->stock_quantity;
        $this->active = $product->active;

        foreach (self::PHOTO_COLUMNS as $i => $column) {
            $this->currentPhotoUrls[$i] = $product->{$column}
                ? Storage::disk('public')->url($product->{$column})
                : null;
        }
    }

    public function removePhoto(int $slot): void
    {
        $column = self::PHOTO_COLUMNS[$slot];

        if ($this->product->{$column}) {
            Storage::disk('public')->delete($this->product->{$column});
            $this->product->update([$column => null]);
        }

        $this->currentPhotoUrls[$slot] = null;
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0'],
            'stockQuantity' => ['required', 'integer', 'min:0'],
            'photos.*' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
        ]);

        $update = [
            'name' => $this->name,
            'description' => $this->description ?: null,
            'price' => (float) $this->price,
            'stock_quantity' => (int) $this->stockQuantity,
            'active' => $this->active,
        ];

        foreach (self::PHOTO_COLUMNS as $slot => $column) {
            if (! $this->photos[$slot]) {
                continue;
            }

            if ($this->product->{$column}) {
                Storage::disk('public')->delete($this->product->{$column});
            }

            $update[$column] = $this->photos[$slot]->store('products', 'public');
        }

        $this->product->update($update);

        foreach (self::PHOTO_COLUMNS as $i => $column) {
            $this->currentPhotoUrls[$i] = $this->product->{$column}
                ? Storage::disk('public')->url($this->product->{$column})
                : null;
        }

        $this->photos = [null, null, null];

        $this->dispatch('saved');
    }

    public function deleteProduct()
    {
        foreach (self::PHOTO_COLUMNS as $column) {
            if ($this->product->{$column}) {
                Storage::disk('public')->delete($this->product->{$column});
            }
        }

        $this->product->delete();

        return $this->redirectRoute('admin.products.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.products.edit');
    }
}
