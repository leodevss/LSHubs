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

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('catalog'), 404);
    }

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = $status;
    }

    public function render()
    {
        $orders = Order::query()->with(['customer', 'invoice', 'items'])
            ->when($this->statusFilter !== 'todos', fn ($query) => $query->where('status', $this->statusFilter))
            ->latest()
            ->get();

        return view('livewire.admin.orders.index', [
            'orders' => $orders,
            'allOrdersCount' => Order::query()->count(),
        ]);
    }
}
