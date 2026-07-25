<?php

namespace App\Livewire\Admin\Quotes;

use App\Models\Quote;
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
        return view('livewire.admin.quotes.index', [
            'quotes' => Quote::query()->with('items')->latest()->get(),
        ]);
    }
}
