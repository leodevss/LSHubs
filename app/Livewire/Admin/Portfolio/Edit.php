<?php

namespace App\Livewire\Admin\Portfolio;

use App\Models\PortfolioItem;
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

    public PortfolioItem $item;

    public string $title = '';

    public string $description = '';

    public bool $active = true;

    /** @var array<int, mixed> up to 3 pending uploads, one per slot, not yet saved. */
    public array $photos = [null, null, null];

    /** @var array<int, ?string> current saved photo URL per slot. */
    public array $currentPhotoUrls = [];

    public function mount(PortfolioItem $item): void
    {
        $this->item = $item;
        $this->title = $item->title;
        $this->description = (string) $item->description;
        $this->active = $item->active;

        foreach (self::PHOTO_COLUMNS as $i => $column) {
            $this->currentPhotoUrls[$i] = $item->{$column}
                ? Storage::disk('public')->url($item->{$column})
                : null;
        }
    }

    public function removePhoto(int $slot): void
    {
        $column = self::PHOTO_COLUMNS[$slot];

        if ($this->item->{$column}) {
            $this->deletePhotoFiles($this->item->{$column});
            $this->item->update([$column => null]);
        }

        $this->currentPhotoUrls[$slot] = null;
    }

    private function deletePhotoFiles(string $path): void
    {
        Storage::disk('public')->delete([$path, PortfolioItem::thumbPathFor($path)]);
    }

    /** Same optimize+thumbnail pipeline as Admin\Products\Edit -- see that
     *  class for why (heavy camera photos, grid vs. detail-view sizing). */
    private function storeOptimizedPhoto($uploadedFile): string
    {
        $filename = Str::random(40).'.jpg';
        $realPath = $uploadedFile->getRealPath();

        $full = (new ImageManager(new Driver))
            ->decodePath($realPath)
            ->scaleDown(width: 1600, height: 1600)
            ->encode(new JpegEncoder(quality: 82));
        Storage::disk('public')->put('portfolio/'.$filename, (string) $full);

        $thumb = (new ImageManager(new Driver))
            ->decodePath($realPath)
            ->scaleDown(width: 480, height: 480)
            ->encode(new JpegEncoder(quality: 60));
        Storage::disk('public')->put('portfolio/thumbs/'.$filename, (string) $thumb);

        return 'portfolio/'.$filename;
    }

    public function save(): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            // Generous on purpose -- this doubles as a place to write full
            // explanatory write-ups (pricing tables, rental terms), not just
            // a short caption.
            'description' => ['nullable', 'string', 'max:8000'],
            'photos.*' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
        ], [], [
            'title' => 'título',
            'description' => 'descrição',
        ]);

        $update = [
            'title' => $this->title,
            'description' => $this->description ?: null,
            'active' => $this->active,
        ];

        foreach (self::PHOTO_COLUMNS as $slot => $column) {
            if (! $this->photos[$slot]) {
                continue;
            }

            if ($this->item->{$column}) {
                $this->deletePhotoFiles($this->item->{$column});
            }

            $update[$column] = $this->storeOptimizedPhoto($this->photos[$slot]);
        }

        $this->item->update($update);

        foreach (self::PHOTO_COLUMNS as $i => $column) {
            $this->currentPhotoUrls[$i] = $this->item->{$column}
                ? Storage::disk('public')->url($this->item->{$column})
                : null;
        }

        $this->photos = [null, null, null];

        $this->dispatch('saved');
    }

    public function deleteItem()
    {
        foreach (self::PHOTO_COLUMNS as $column) {
            if ($this->item->{$column}) {
                $this->deletePhotoFiles($this->item->{$column});
            }
        }

        $this->item->delete();

        return $this->redirectRoute('admin.portfolio.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.portfolio.edit');
    }
}
