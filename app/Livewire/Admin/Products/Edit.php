<?php

namespace App\Livewire\Admin\Products;

use App\Models\Product;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;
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

    public bool $hidePrice = false;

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
        $this->hidePrice = (bool) $product->hide_price;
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
            $this->deletePhotoFiles($this->product->{$column});
            $this->product->update([$column => null]);
        }

        $this->currentPhotoUrls[$slot] = null;
    }

    private function deletePhotoFiles(string $path): void
    {
        Storage::disk('public')->delete([$path, Product::thumbPathFor($path)]);
    }

    /**
     * A phone photo straight off the camera easily runs 3-8MB -- stored and
     * served as-is, that's what was making this screen (and the catalog
     * that reuses these same files) feel heavy to load, even though it's
     * only ever displayed as a thumbnail or a modal-sized image. Capping
     * the longest side at 1600px and re-encoding as JPEG@82 gets a typical
     * product photo down to well under 500KB with no visible quality loss
     * at the sizes this app actually displays it. EXIF-based rotation
     * (phones often store landscape photos "sideways" with an orientation
     * flag) is handled automatically by the driver before this runs.
     *
     * A second, much smaller copy (480px, quality 60) is stored alongside
     * it for the catalog grid -- that's what actually made the grid slow:
     * every card was loading the same full-size photo the detail view
     * uses, when a card is never shown bigger than ~180px.
     */
    private function storeOptimizedPhoto($uploadedFile): string
    {
        $filename = Str::random(40).'.jpg';
        $realPath = $uploadedFile->getRealPath();

        $full = (new ImageManager(new Driver))
            ->decodePath($realPath)
            ->scaleDown(width: 1600, height: 1600)
            ->encode(new JpegEncoder(quality: 82));
        Storage::disk('public')->put('products/'.$filename, (string) $full);

        $thumb = (new ImageManager(new Driver))
            ->decodePath($realPath)
            ->scaleDown(width: 480, height: 480)
            ->encode(new JpegEncoder(quality: 60));
        Storage::disk('public')->put('products/thumbs/'.$filename, (string) $thumb);

        return 'products/'.$filename;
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
            'hide_price' => $this->hidePrice,
            'stock_quantity' => (int) $this->stockQuantity,
            'active' => $this->active,
        ];

        foreach (self::PHOTO_COLUMNS as $slot => $column) {
            if (! $this->photos[$slot]) {
                continue;
            }

            if ($this->product->{$column}) {
                $this->deletePhotoFiles($this->product->{$column});
            }

            $update[$column] = $this->storeOptimizedPhoto($this->photos[$slot]);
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
                $this->deletePhotoFiles($this->product->{$column});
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
