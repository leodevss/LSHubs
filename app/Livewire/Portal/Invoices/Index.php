<?php

namespace App\Livewire\Portal\Invoices;

use App\Models\Invoice;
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
        abort_unless(TenantContext::current()->hasModule('invoicing'), 404);
    }

    public function render()
    {
        return view('livewire.portal.invoices.index', [
            'theme' => HubTheme::current(),
            'invoices' => Invoice::query()
                ->where('customer_id', Auth::guard('portal')->id())
                ->orderByDesc('due_date')
                ->get(),
        ]);
    }
}
