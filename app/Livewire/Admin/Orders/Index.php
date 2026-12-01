<?php

namespace App\Livewire\Admin\Orders;

use App\Models\Order;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    #[Url]
    public string $statusFilter = 'todos';

    /** Nome do cliente ou número do pedido. */
    #[Url(as: 'q')]
    public string $search = '';

    public int $perPage = 30;

    public function mount(): void
    {
        $tenant = TenantContext::current();

        abort_unless($tenant->hasModule('catalog') && $tenant->catalog_show_prices, 404);
    }

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = $status;
        $this->perPage = 30;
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
        $number = (int) ltrim($search, '#');

        $base = Order::query()->when($search !== '', fn ($q) => $q->where(function ($w) use ($search, $number) {
            $w->whereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            if ($number > 0) {
                $w->orWhere('id', $number);
            }
        }));

        $filtered = (clone $base)->when($this->statusFilter !== 'todos', fn ($query) => $query->where('status', $this->statusFilter));
        $total = (clone $filtered)->count();

        $counts = (clone $base)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('livewire.admin.orders.index', [
            'orders' => $filtered->with(['customer', 'invoice', 'items'])->latest()->limit($this->perPage)->get(),
            'allOrdersCount' => Order::query()->count(),
            'counts' => ['todos' => $counts->sum()] + $counts->all(),
            'hasMore' => $total > $this->perPage,
        ]);
    }
}
