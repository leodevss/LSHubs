<?php

namespace App\Livewire\Portal\Invoices;

use App\Models\Invoice;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class Show extends Component
{
    public Invoice $invoice;

    public function mount(Invoice $invoice): void
    {
        abort_unless(TenantContext::current()->hasModule('invoicing'), 404);

        // The TenantScope global scope already keeps this route-model-bound
        // lookup within the current tenant; this additionally confirms the
        // invoice belongs to the logged-in customer specifically, not just
        // to the tenant at large.
        abort_unless($invoice->customer_id === Auth::guard('portal')->id(), 404);

        $this->invoice = $invoice;
    }

    public function render()
    {
        return view('livewire.portal.invoices.show', [
            'theme' => HubTheme::current(),
        ]);
    }
}
