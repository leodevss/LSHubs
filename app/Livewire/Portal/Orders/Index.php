<?php

namespace App\Livewire\Portal\Orders;

use App\Models\Order;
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
        $tenant = TenantContext::current();

        abort_unless($tenant->hasModule('catalog') && $tenant->catalog_show_prices, 404);
    }

    public function render()
    {
        return view('livewire.portal.orders.index', [
            'theme' => HubTheme::current(),
            'orders' => Order::query()
                ->with(['items', 'invoice'])
                ->where('customer_id', Auth::guard('portal')->id())
                ->latest()
                ->get(),
        ]);
    }
}
