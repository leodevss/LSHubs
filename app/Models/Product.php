<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'description', 'price', 'stock_quantity', 'photo_path', 'photo_path_2', 'photo_path_3', 'active', 'position'])]
class Product extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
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

    public function inStock(): bool
    {
        return $this->stock_quantity > 0;
    }
}
