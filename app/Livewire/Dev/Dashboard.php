<?php

namespace App\Livewire\Dev;

use App\Models\Customer;
use App\Models\Tenant;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dev')]
class Dashboard extends Component
{
    public function render()
    {
        $now = now();

        // customers() and modules() are both tenant-scoped (BelongsToTenant);
        // a Dev-only cross-tenant view has to explicitly opt out of that
        // scope, or these come back zero for every tenant (fail-closed).
        [$paying, $totalCustomers] = TenantContext::runWithoutTenant(function () use ($now) {
            $paying = Tenant::query()
                ->whereNotNull('subscription_active_until')->where('subscription_active_until', '>', $now)
                ->with('modules')->get();

            return [$paying, Customer::query()->count()];
        });

        return view('livewire.dev.dashboard', [
            'totalTenants' => Tenant::query()->count(),
            'activeTenants' => Tenant::query()->where('status', 'active')->count(),
            'suspendedTenants' => Tenant::query()->where('status', 'suspended')->count(),
            'trialTenants' => Tenant::query()
                ->whereNotNull('trial_ends_at')->where('trial_ends_at', '>', $now)
                ->where(function ($query) use ($now) {
                    $query->whereNull('subscription_active_until')->orWhere('subscription_active_until', '<=', $now);
                })->count(),
            'payingTenants' => $paying->count(),
            'mrr' => $paying->sum(fn (Tenant $tenant) => $tenant->monthlyPrice()),
            'totalCustomers' => $totalCustomers,
            'recentTenants' => Tenant::query()->latest()->take(6)->get(),
            // Testes grátis acabando nos próximos 7 dias -- quem vale um contato agora.
            'endingTrials' => Tenant::query()
                ->whereNotNull('trial_ends_at')->whereBetween('trial_ends_at', [$now, $now->copy()->addDays(7)])
                ->where(fn ($q) => $q->whereNull('subscription_active_until')->orWhere('subscription_active_until', '<=', $now))
                ->where('lifetime_access', false)
                ->orderBy('trial_ends_at')->take(6)->get(),
            'newThisMonth' => Tenant::query()->where('created_at', '>=', $now->copy()->startOfMonth())->count(),
            'fila' => \App\Models\Prospect::filaDoDiaCount(),
            'problemas' => \App\Models\SupportReport::openCount(),
            'hubDevices' => \App\Support\HubVisits::summary(),
            'prospectsTotal' => \App\Models\Prospect::query()->count(),
            'prospectsHot' => \App\Models\Prospect::query()->where('temperatura', 'quente')->whereNotIn('status', ['fechado', 'recusou'])->count(),
        ]);
    }
}
