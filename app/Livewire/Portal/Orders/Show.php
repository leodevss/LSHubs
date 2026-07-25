<?php

namespace App\Livewire\Portal\Orders;

use App\Models\Order;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class Show extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        abort_unless(TenantContext::current()->hasModule('catalog'), 404);

        // The TenantScope global scope already keeps this route-model-bound
        // lookup within the current tenant; this additionally confirms the
        // order belongs to the logged-in customer specifically.
        abort_unless($order->customer_id === Auth::guard('portal')->id(), 404);

        $this->order = $order->load(['items', 'invoice']);
    }

    public function render()
    {
        return view('livewire.portal.orders.show', [
            'theme' => HubTheme::current(),
        ]);
    }
}
