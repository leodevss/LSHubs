<?php

namespace App\Livewire\Public;

use App\Models\HubLink;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public')]
class Signup extends Component
{
    /**
     * 1 = empresa/subdomínio, 2 = tipo de negócio, 3 = módulos, 4 = acesso.
     */
    public int $step = 1;

    public string $name = '';

    public string $subdomain = '';

    public ?string $businessVertical = null;

    public string $businessType = '';

    public string $adminName = '';

    public string $adminEmail = '';

    public string $adminPassword = '';

    /** @var array<int, string> */
    public array $selectedModules = [];

    public function moduleCatalog(): array
    {
        return config('modules.catalog');
    }

    public function verticals(): array
    {
        return config('business_verticals');
    }

    public function totalPrice(): float
    {
        $catalog = $this->moduleCatalog();

        $modulesTotal = collect($this->selectedModules)
            ->sum(fn (string $key) => (float) ($catalog[$key]['price'] ?? 0));

        return (float) config('modules.base_price') + $modulesTotal;
    }

    public function updatedName(): void
    {
        // Only pre-fill while the visitor hasn't touched the subdomain
        // field themselves -- once they have, typing a name shouldn't
        // clobber a value they already chose.
        if ($this->subdomain === '' || $this->subdomain === Str::slug($this->name)) {
            $this->subdomain = Str::slug($this->name);
        }
    }

    public function goToStep2(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'subdomain' => [
                'required', 'string', 'max:63',
                'regex:/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/',
                Rule::unique('tenants', 'subdomain'),
                Rule::notIn([config('ardesk.dev_subdomain')]),
            ],
        ], [
            'subdomain.regex' => 'Só letras minúsculas, números e hífen (sem começar ou terminar com hífen).',
            'subdomain.not_in' => 'Esse subdomínio é reservado.',
        ]);

        $this->step = 2;
    }

    public function selectVertical(string $key): void
    {
        $verticals = $this->verticals();
        abort_unless(isset($verticals[$key]), 404);

        $this->businessVertical = $key;
        $this->selectedModules = $verticals[$key]['modules'];
        $this->step = 3;
    }

    public function goToStep4(): void
    {
        $this->step = 4;
    }

    public function backTo(int $step): void
    {
        $this->step = $step;
    }

    public function save()
    {
        $this->validate([
            'adminName' => ['required', 'string', 'max:255'],
            'adminEmail' => ['required', 'email', 'max:255', 'unique:users,email'],
            'adminPassword' => ['required', 'string', 'min:8'],
            'selectedModules' => ['array'],
            'selectedModules.*' => [Rule::in(array_keys($this->moduleCatalog()))],
        ]);

        $slug = Str::slug($this->name);
        if (Tenant::withTrashed()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::random(4);
        }

        $verticalLabel = $this->businessVertical ? ($this->verticals()[$this->businessVertical]['label'] ?? null) : null;

        $tenant = Tenant::query()->create([
            'name' => $this->name,
            'slug' => $slug,
            'subdomain' => $this->subdomain,
            'business_type' => $this->businessType ?: $verticalLabel,
            'status' => 'active',
            'trial_ends_at' => now()->addDays(14),
        ]);

        $user = User::query()->create([
            'name' => $this->adminName,
            'email' => $this->adminEmail,
            'password' => $this->adminPassword,
            'type' => 'admin',
            'tenant_id' => $tenant->id,
        ]);

        foreach ($this->selectedModules as $moduleKey) {
            $tenant->modules()->create(['module_key' => $moduleKey]);
        }

        // Built-in Hub buttons start disabled (address/quick_quote need data
        // the tenant hasn't entered yet) except scheduling, seeded only when
        // that module was chosen above. Área do Cliente only earns its own
        // button when there's something in it besides what Agendamento
        // already covers on its own (booking + "seus agendamentos" both
        // live right there) -- a scheduling-only salão has no real use for
        // a second, mostly-empty client area.
        $hasClientAreaContent = collect(['invoicing', 'service_orders', 'contract'])
            ->intersect($this->selectedModules)
            ->isNotEmpty();

        $tenant->hubLinks()->createMany(array_filter([
            ['type' => 'address', 'enabled' => false, 'position' => 0],
            ['type' => 'quick_quote', 'enabled' => false, 'position' => 1],
            ['type' => 'client_area', 'enabled' => $hasClientAreaContent, 'position' => 2],
            in_array('scheduling', $this->selectedModules, true)
                ? ['type' => 'scheduling', 'enabled' => true, 'position' => 3]
                : null,
            in_array('catalog', $this->selectedModules, true)
                ? ['type' => 'catalog', 'enabled' => true, 'position' => 4]
                : null,
        ]));

        // See ClaimAccountController: signup happens on the base domain, the
        // new account lives on its own subdomain, and those two hosts can't
        // share a session cookie -- this signed link is what makes the
        // handoff land already logged in instead of at a login screen.
        $expires = now()->addMinutes(10)->timestamp;
        $signature = hash_hmac('sha256', "{$tenant->id}|{$user->id}|{$expires}", config('app.key'));
        $claimUrl = $tenant->publicUrl('admin.claim', ['user' => $user->id, 'expires' => $expires, 'signature' => $signature]);

        return $this->redirect($claimUrl);
    }

    public function render()
    {
        return view('livewire.public.signup');
    }
}
