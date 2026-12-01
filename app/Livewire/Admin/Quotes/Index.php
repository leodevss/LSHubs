<?php

namespace App\Livewire\Admin\Quotes;

use App\Models\Quote;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    #[Url(as: 'q')]
    public string $search = '';

    public int $perPage = 30;

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('service_orders'), 404);
    }

    public function updatedSearch(): void
    {
        $this->perPage = 30;
    }

    public function loadMore(): void
    {
        $this->perPage += 30;
    }

    public function render()
    {
        $search = trim($this->search);
        $query = Quote::query()->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
            ->where('client_name', 'like', "%{$search}%")
            ->orWhere('client_location', 'like', "%{$search}%")
            ->orWhereHas('items', fn ($i) => $i->where('description', 'like', "%{$search}%"))));

        $total = (clone $query)->count();

        return view('livewire.admin.quotes.index', [
            'quotes' => $query->with('items')->latest()->limit($this->perPage)->get(),
            'totalCount' => Quote::query()->count(),
            'hasMore' => $total > $this->perPage,
        ]);
    }
}
