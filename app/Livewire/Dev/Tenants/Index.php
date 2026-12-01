<?php

namespace App\Livewire\Dev\Tenants;

use App\Models\Tenant;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.dev')]
class Index extends Component
{
    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $filter = '';

    /** Situação de acesso de cada loja: pagante, vitalício, teste ou vencido. */
    public static function access(Tenant $tenant): array
    {
        $now = now();

        return match (true) {
            $tenant->isLifetime() => ['key' => 'pagante', 'label' => 'Vitalício', 'detail' => 'sem vencimento', 'tone' => 'violet'],
            $tenant->subscription_active_until && $now->lt($tenant->subscription_active_until) => ['key' => 'pagante', 'label' => 'Assinante', 'detail' => 'até '.$tenant->subscription_active_until->format('d/m/Y'), 'tone' => 'ok'],
            $tenant->trial_ends_at && $now->lt($tenant->trial_ends_at) => ['key' => 'teste', 'label' => 'Teste grátis', 'detail' => (($d = (int) ceil($now->diffInDays($tenant->trial_ends_at))) === 1 ? 'falta 1 dia' : "faltam {$d} dias"), 'tone' => $d <= 2 ? 'warn' : 'info'],
            default => ['key' => 'vencido', 'label' => 'Vencido', 'detail' => $tenant->trial_ends_at ? 'desde '.($tenant->subscription_active_until ?? $tenant->trial_ends_at)->format('d/m/Y') : null, 'tone' => 'bad'],
        };
    }

    public function render()
    {
        // customers() is tenant-scoped (BelongsToTenant); withCount() builds
        // that subquery immediately, so the cross-tenant bypass has to be
        // active before withCount() is even called, not just around get().
        $all = TenantContext::runWithoutTenant(fn () => Tenant::query()
            ->with(['users' => fn ($query) => $query->oldest(), 'modules'])
            ->withCount('customers')
            ->latest()
            ->get());

        $counts = [
            '' => $all->count(),
            'pagante' => $all->filter(fn ($t) => self::access($t)['key'] === 'pagante')->count(),
            'teste' => $all->filter(fn ($t) => self::access($t)['key'] === 'teste')->count(),
            'vencido' => $all->filter(fn ($t) => self::access($t)['key'] === 'vencido')->count(),
            'suspenso' => $all->where('status', 'suspended')->count(),
        ];

        $q = mb_strtolower(trim($this->search));
        $tenants = $all
            ->when($this->filter === 'suspenso', fn ($c) => $c->where('status', 'suspended'))
            ->when(in_array($this->filter, ['pagante', 'teste', 'vencido'], true), fn ($c) => $c->filter(fn ($t) => self::access($t)['key'] === $this->filter))
            ->when($q !== '', fn ($c) => $c->filter(fn ($t) => str_contains(mb_strtolower($t->name.' '.$t->subdomain.' '.$t->business_type.' '.$t->users->first()?->email), $q)))
            ->values();

        return view('livewire.dev.tenants.index', [
            'tenants' => $tenants,
            'counts' => $counts,
            'mrr' => $all->filter(fn ($t) => ! $t->isLifetime() && self::access($t)['key'] === 'pagante')->sum(fn ($t) => $t->monthlyPrice()),
        ]);
    }
}
