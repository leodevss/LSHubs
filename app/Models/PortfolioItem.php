<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'description', 'photo_path', 'photo_path_2', 'photo_path_3', 'active', 'position'])]
class PortfolioItem extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /** Small, fast-loading cover for the portfolio grid -- see Product::photoThumbUrl(). */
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

    /** Up to 3 photos (cover + 2 extra), in order -- used by the case detail gallery. */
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
        return 'portfolio/thumbs/'.basename($photoPath);
    }

    /**
     * Turns plain-text description into structured blocks for elegant
     * rendering -- this is what makes a pasted price list or a set of
     * rental terms read as real sections instead of one flat wall of text.
     * Deliberately simple (no markdown library, no HTML from the admin):
     * a line ending in ":" is a section heading, lines starting with
     * "•"/"-" group into a bullet list, everything else is a paragraph.
     *
     * @return array<int, array{type: string, text?: string, items?: array<int, string>}>
     */
    public function descriptionBlocks(): array
    {
        $blocks = [];
        $currentList = [];

        $flushList = function () use (&$blocks, &$currentList) {
            if ($currentList) {
                $blocks[] = ['type' => 'list', 'items' => $currentList];
                $currentList = [];
            }
        };

        foreach (explode("\n", (string) $this->description) as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (str_starts_with($line, '•') || str_starts_with($line, '-')) {
                $currentList[] = trim(ltrim($line, '•- '));

                continue;
            }

            $flushList();

            $blocks[] = str_ends_with($line, ':')
                ? ['type' => 'heading', 'text' => rtrim($line, ':')]
                : ['type' => 'paragraph', 'text' => $line];
        }

        $flushList();

        return $blocks;
    }
}
