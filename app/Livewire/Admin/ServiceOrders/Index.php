<?php

namespace App\Livewire\Admin\ServiceOrders;

use App\Models\ServiceOrder;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('service_orders'), 404);
    }

    public function render()
    {
        return view('livewire.admin.service-orders.index', [
            'serviceOrders' => ServiceOrder::query()->with('customer')->latest()->get(),
        ]);
    }
}
