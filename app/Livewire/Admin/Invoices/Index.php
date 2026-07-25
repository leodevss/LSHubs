<?php

namespace App\Livewire\Admin\Invoices;

use App\Models\Invoice;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('invoicing'), 404);
    }

    public function render()
    {
        return view('livewire.admin.invoices.index', [
            'invoices' => Invoice::query()->with('customer')->latest('due_date')->get(),
        ]);
    }
}
