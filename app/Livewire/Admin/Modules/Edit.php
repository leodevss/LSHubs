<?php

namespace App\Livewire\Admin\Modules;

use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Edit extends Component
{
    /** @var array<string, bool> */
    public array $enabled = [];

    public function mount(): void
    {
        $tenant = TenantContext::current();

        foreach (array_keys(config('modules.catalog')) as $key) {
            $this->enabled[$key] = $tenant->hasModule($key);
        }
    }

    public function moduleCatalog(): array
    {
        return config('modules.catalog');
    }

    public function totalPrice(): float
    {
        $catalog = $this->moduleCatalog();

        $modulesTotal = collect($this->enabled)
            ->filter()
            ->keys()
            ->sum(fn (string $key) => (float) ($catalog[$key]['price'] ?? 0));

        return (float) config('modules.base_price') + $modulesTotal;
    }

    public function save(): void
    {
        $tenant = TenantContext::current();

        foreach ($this->enabled as $key => $isEnabled) {
            $has = $tenant->hasModule($key);

            if ($isEnabled && ! $has) {
                $tenant->modules()->create(['module_key' => $key]);
            } elseif (! $isEnabled && $has) {
                $tenant->modules()->where('module_key', $key)->delete();
            }
        }

        $tenant->unsetRelation('modules');
        $this->dispatch('saved');
    }

    public function render()
    {
        return view('livewire.admin.modules.edit');
    }
}
