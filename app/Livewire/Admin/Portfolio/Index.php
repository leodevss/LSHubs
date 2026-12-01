<?php

namespace App\Livewire\Admin\Portfolio;

use App\Models\PortfolioItem;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    public string $newTitle = '';

    #[Url(as: 'q')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function addItem(): void
    {
        $this->validate([
            'newTitle' => ['required', 'string', 'max:255'],
        ], [], [
            'newTitle' => 'título',
        ]);

        $item = PortfolioItem::query()->create([
            'title' => $this->newTitle,
            'active' => true,
            'position' => PortfolioItem::query()->count(),
        ]);

        $this->reset('newTitle');

        $this->redirectRoute('admin.portfolio.edit', $item, navigate: true);
    }

    public function toggleActive(int $id): void
    {
        $item = PortfolioItem::query()->find($id);
        $item?->update(['active' => ! $item->active]);
    }

    public function deleteItem(int $id): void
    {
        $item = PortfolioItem::query()->find($id);

        if (! $item) {
            return;
        }

        foreach (['photo_path', 'photo_path_2', 'photo_path_3'] as $column) {
            if ($item->{$column}) {
                Storage::disk('public')->delete([$item->{$column}, PortfolioItem::thumbPathFor($item->{$column})]);
            }
        }

        $item->delete();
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
        $items = PortfolioItem::query()->orderBy('position')->get();
        $index = $items->search(fn (PortfolioItem $item) => $item->id === $id);
        $neighborIndex = $index + $direction;

        if ($index === false || ! $items->has($neighborIndex)) {
            return;
        }

        $current = $items[$index];
        $neighbor = $items[$neighborIndex];

        [$currentPosition, $neighborPosition] = [$current->position, $neighbor->position];
        $current->update(['position' => $neighborPosition]);
        $neighbor->update(['position' => $currentPosition]);
    }

    public function render()
    {
        return view('livewire.admin.portfolio.index', [
            'totalCount' => PortfolioItem::query()->count(),
            'items' => PortfolioItem::query()
                ->when($this->search, fn ($query) => $query->where('title', 'like', '%'.$this->search.'%'))
                ->orderBy('position')
                ->paginate(15),
        ]);
    }
}
