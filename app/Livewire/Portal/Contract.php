<?php

namespace App\Livewire\Portal;

use App\Support\HubTheme;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class Contract extends Component
{
    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('contract'), 404);
    }

    public function render()
    {
        return view('livewire.portal.contract', [
            'customer' => Auth::guard('portal')->user(),
            'theme' => HubTheme::current(),
        ]);
    }
}
