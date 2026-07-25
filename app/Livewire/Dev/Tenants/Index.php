<?php

namespace App\Livewire\Dev\Tenants;

use App\Models\Tenant;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dev')]
class Index extends Component
{
    public function render()
    {
        // customers() is tenant-scoped (BelongsToTenant); withCount() builds
        // that subquery immediately, so the cross-tenant bypass has to be
        // active before withCount() is even called, not just around get().
        $tenants = TenantContext::runWithoutTenant(fn () => Tenant::query()
            ->with(['users' => fn ($query) => $query->oldest()])
            ->withCount('customers')
            ->latest()
            ->get());

        return view('livewire.dev.tenants.index', [
            'tenants' => $tenants,
        ]);
    }
}
