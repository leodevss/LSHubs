<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'description', 'price', 'hide_price', 'stock_quantity', 'photo_path', 'photo_path_2', 'photo_path_3', 'active', 'position'])]
class Product extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'hide_price' => 'boolean',
            'stock_quantity' => 'integer',
            'active' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /**
     * A small, fast-loading version of the cover photo for the catalog
     * grid -- a customer never sees this at more than card size, so there's
     * no reason to ship the same ~350KB file used by the full-size detail
     * view for every card on the page. Falls back to the full photo for
     * anything uploaded before thumbnails existed.
     */
    public function photoThumbUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        $thumbPath = self::thumbPathFor($this->photo_path);

        return Storage::disk('public')->exists($thumbPath)
            ? Storage::disk('public')->url($thumbPath)
            : $this->photoUrl();
    }

    /**
     * Up to 3 photos (cover + 2 extra), in order, skipping empty slots --
     * used by the catalog detail modal's gallery.
     */
    public function photoUrls(): array
    {
        return collect([$this->photo_path, $this->photo_path_2, $this->photo_path_3])
            ->filter()
            ->map(fn (string $path) => Storage::disk('public')->url($path))
            ->values()
            ->all();
    }

    public static function thumbPathFor(string $photoPath): string
    {
        return 'products/thumbs/'.basename($photoPath);
    }

    public function inStock(): bool
    {
        return $this->stock_quantity > 0;
    }
}
