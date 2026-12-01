<?php

namespace App\Livewire\Admin\Modules;

use App\Models\HubLink;
use App\Models\Tenant;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Edit extends Component
{
    /** @var array<string, bool> */
    public array $enabled = [];

    /** Only relevant when the catalog module is on -- see save(). */
    public bool $catalogShowPrices = true;

    public function mount(): void
    {
        $tenant = TenantContext::current();

        foreach (array_keys(config('modules.catalog')) as $key) {
            $this->enabled[$key] = $tenant->hasModule($key);
        }

        $this->catalogShowPrices = $tenant->catalog_show_prices;
    }

    public function moduleCatalog(): array
    {
        return config('modules.catalog');
    }

    public function totalPrice(): float
    {
        $enabledKeys = collect($this->enabled)->filter()->keys()->all();

        return Tenant::priceFor($enabledKeys);
    }

    /** Module keys that have their own dedicated Hub Digital button type. */
    private const BUILT_IN_LINK_MODULES = ['scheduling', 'catalog'];

    public function save(): void
    {
        $tenant = TenantContext::current();

        foreach ($this->enabled as $key => $isEnabled) {
            $has = $tenant->hasModule($key);

            if ($isEnabled && ! $has) {
                $tenant->modules()->create(['module_key' => $key]);
                $this->ensureHubLinkEnabled($key);
            } elseif (! $isEnabled && $has) {
                $tenant->modules()->where('module_key', $key)->delete();
                $this->disableHubLink($key);
            }
        }

        $tenant->update(['catalog_show_prices' => $this->catalogShowPrices]);

        $tenant->unsetRelation('modules');
        $this->dispatch('saved');
    }

    /**
     * Signup creates the matching Hub Digital button the moment a module is
     * chosen -- turning a module on later, here, needs to do the same thing,
     * otherwise the lojista enables e.g. Agendamento and the button never
     * shows up anywhere (not even as a toggle in Hub Digital's own wizard,
     * since that screen only lists rows that already exist).
     */
    private function ensureHubLinkEnabled(string $moduleKey): void
    {
        if (! in_array($moduleKey, self::BUILT_IN_LINK_MODULES, true)) {
            return;
        }

        $existing = HubLink::query()->where('type', $moduleKey)->first();

        if ($existing) {
            $existing->update(['enabled' => true]);

            return;
        }

        HubLink::query()->create([
            'type' => $moduleKey,
            'icon' => $moduleKey === 'scheduling' ? 'calendar' : 'shop',
            'enabled' => true,
            'position' => HubLink::query()->max('position') + 1,
        ]);
    }

    /**
     * Turning the module back off: keep the row (and any custom label the
     * lojista set) but disable it, rather than deleting -- Portal\Hub also
     * gates scheduling/catalog links on hasModule() independently, so this
     * is belt-and-suspenders, not the only thing hiding the button.
     */
    private function disableHubLink(string $moduleKey): void
    {
        if (! in_array($moduleKey, self::BUILT_IN_LINK_MODULES, true)) {
            return;
        }

        HubLink::query()->where('type', $moduleKey)->update(['enabled' => false]);
    }

    public function render()
    {
        return view('livewire.admin.modules.edit');
    }
}
