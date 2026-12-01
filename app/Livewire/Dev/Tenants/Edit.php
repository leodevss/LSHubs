<?php

namespace App\Livewire\Dev\Tenants;

use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dev')]
class Edit extends Component
{
    public Tenant $tenant;

    public string $name = '';

    public string $subdomain = '';

    public string $planTier = 'standard';

    public function mount(Tenant $tenant): void
    {
        $this->tenant = $tenant;
        $this->name = $tenant->name;
        $this->subdomain = $tenant->subdomain;
        $this->planTier = $tenant->plan_tier;
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'subdomain' => [
                'required', 'string', 'max:63',
                'regex:/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/',
                Rule::unique('tenants', 'subdomain')->ignore($this->tenant->id),
                Rule::notIn([config('ardesk.dev_subdomain')]),
            ],
            'planTier' => ['required', 'in:standard,premium'],
        ], [
            'subdomain.regex' => 'Só letras minúsculas, números e hífen (sem começar ou terminar com hífen).',
            'subdomain.not_in' => 'Esse subdomínio é reservado para o painel da LewSoft.',
        ]);

        $this->tenant->update([
            'name' => $this->name,
            'subdomain' => $this->subdomain,
            'plan_tier' => $this->planTier,
        ]);

        $this->dispatch('tenant-saved');
    }

    public function toggleStatus(): void
    {
        $this->tenant->update([
            'status' => $this->tenant->status === 'active' ? 'suspended' : 'active',
        ]);
    }

    /**
     * Override manual pra quando a verificação automática (DNS) do lojista
     * bater estranho (cache de DNS, propagação lenta) mas o domínio já foi
     * conferido na mão. Não mexe em Apache/certificado -- ver
     * App\Console\Commands\ProvisionCustomDomain pra isso.
     */
    public function alternarVerificacaoDominio(): void
    {
        if (! $this->tenant->custom_domain) {
            return;
        }

        $this->tenant->update([
            'custom_domain_verified_at' => $this->tenant->custom_domain_verified_at ? null : now(),
        ]);
    }

    /**
     * Soft delete (Tenant usa SoftDeletes) -- some do painel e das listagens,
     * mas o registro e os dados relacionados (clientes, cobranças, OS) ficam
     * preservados no banco, dá pra restaurar se for engano.
     */
    public function excluir()
    {
        $this->tenant->delete();

        return $this->redirectRoute('dev.tenants.index', navigate: true);
    }

    public function render()
    {
        // customers/invoices/serviceOrders/modules are all tenant-scoped
        // (BelongsToTenant) -- a Dev-only cross-tenant lookup has to
        // explicitly opt out, or these read back zero (fail-closed).
        $stats = TenantContext::runWithoutTenant(function () {
            $this->tenant->loadCount(['customers', 'invoices', 'serviceOrders'])->load(['modules', 'users' => fn ($query) => $query->oldest()]);

            return [
                'monthlyPrice' => $this->tenant->monthlyPrice(),
                'moduleLabels' => $this->tenant->modules->map(
                    fn ($module) => config("modules.catalog.{$module->module_key}.label", $module->module_key)
                ),
            ];
        });

        return view('livewire.dev.tenants.edit', [
            'admin' => $this->tenant->users->first(),
            'monthlyPrice' => $stats['monthlyPrice'],
            'moduleLabels' => $stats['moduleLabels'],
            'hubDevices' => \App\Support\HubVisits::summary($this->tenant),
        ]);
    }
}
