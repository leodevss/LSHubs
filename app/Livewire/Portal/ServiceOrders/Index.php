<?php

namespace App\Livewire\Portal\ServiceOrders;

use App\Models\ServiceOrder;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class Index extends Component
{
    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('service_orders'), 404);
    }

    public function render()
    {
        return view('livewire.portal.service-orders.index', [
            'theme' => HubTheme::current(),
            'serviceOrders' => ServiceOrder::query()
                ->where('customer_id', Auth::guard('portal')->id())
                ->latest()
                ->get(),
        ]);
    }
}
