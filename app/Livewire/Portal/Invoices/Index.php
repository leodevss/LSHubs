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
        $invoices = Invoice::query()
            ->where('customer_id', Auth::guard('portal')->id())
            ->get();

        $openInvoices = $invoices->whereIn('status', ['pendente', 'atrasado'])->sortBy('due_date')->values();
        $paidInvoices = $invoices->where('status', 'pago')->sortByDesc('due_date')->values();

        return view('livewire.portal.invoices.index', [
            'theme' => HubTheme::current(),
            'openInvoices' => $openInvoices,
            'paidInvoices' => $paidInvoices,
            'openTotal' => $openInvoices->sum('amount'),
            'hasOverdue' => $openInvoices->contains('status', 'atrasado'),
        ]);
    }
}
