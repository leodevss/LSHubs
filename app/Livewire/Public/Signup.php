<?php

namespace App\Livewire\Public;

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
     * 1 = empresa/subdomínio, 2 = plano (simples/completo), 3 = tipo de
     * negócio (só no plano completo), 4 = módulos (só no plano completo),
     * 5 = acesso. Quem escolhe o plano simples pula direto do 2 pro 5.
     */
    public int $step = 1;

    public string $name = '';

    public string $subdomain = '';

    /** 'simple' = só Hub com links, 'full' = módulos (agendamento/catálogo/etc). */
    public ?string $planTier = null;

    public ?string $businessVertical = null;

    public string $businessType = '';

    public string $adminName = '';

    public string $adminEmail = '';

    public string $adminPassword = '';

    /** @var array<int, string> */
    public array $selectedModules = [];

    public string $referralCode = '';

    /** Name to show as "indicado por {name}" once a valid code is typed/pre-filled -- null means no match. */
    public ?string $referrerName = null;

    public function mount(): void
    {
        $this->referralCode = strtoupper((string) request()->query('ref', ''));
        $this->lookupReferrer();
    }

    public function updatedReferralCode(): void
    {
        $this->lookupReferrer();
    }

    private function lookupReferrer(): void
    {
        $code = strtoupper(trim($this->referralCode));

        $this->referrerName = $code === ''
            ? null
            : Tenant::where('referral_code', $code)->value('name');
    }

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
        return Tenant::priceFor($this->selectedModules);
    }

    /**
     * Indicador de passos no topo -- some pra 3 passos assim que o visitante
     * escolhe o plano simples, já que ele pula direto pro passo de acesso.
     *
     * @return array<int, string>
     */
    public function stepList(): array
    {
        if ($this->planTier === 'simple') {
            return [1 => 'Empresa', 2 => 'Plano', 5 => 'Acesso'];
        }

        if ($this->planTier === 'essential') {
            return [1 => 'Empresa', 2 => 'Plano', 4 => 'Módulo', 5 => 'Acesso'];
        }

        return [1 => 'Empresa', 2 => 'Plano', 3 => 'Negócio', 4 => 'Módulos', 5 => 'Acesso'];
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
                // Endereços que o próprio sistema usa (painel, vitrine, WhatsApp, www...).
                Rule::notIn([config('ardesk.dev_subdomain'), 'www', 'lshubs', 'evolution', 'api', 'mail', 'admin', 'app', 'suporte', 'ajuda', 'blog']),
            ],
        ], [
            'subdomain.regex' => 'Só letras minúsculas, números e hífen (sem começar ou terminar com hífen).',
            'subdomain.not_in' => 'Esse subdomínio é reservado.',
        ]);

        $this->step = 2;
    }

    public function selectPlanSimple(): void
    {
        $this->planTier = 'simple';
        $this->businessVertical = null;
        $this->businessType = '';
        $this->selectedModules = [];
        $this->step = 5;
    }

    /** Essencial: um módulo só (escolhido no passo 4). */
    public function selectPlanEssential(): void
    {
        $this->planTier = 'essential';
        $this->businessVertical = null;
        $this->businessType = '';
        $this->selectedModules = array_slice($this->selectedModules, 0, 1);
        $this->step = 4;
    }

    public function chooseOnlyModule(string $key): void
    {
        abort_unless(array_key_exists($key, $this->moduleCatalog()), 404);
        $this->selectedModules = [$key];
    }

    public function selectPlanFull(): void
    {
        $this->planTier = 'full';
        $this->step = 3;
    }

    public function selectVertical(string $key): void
    {
        $verticals = $this->verticals();
        abort_unless(isset($verticals[$key]), 404);

        $this->businessVertical = $key;
        $this->selectedModules = $verticals[$key]['modules'];
        $this->step = 4;
    }

    public function goToAccessStep(): void
    {
        if ($this->planTier === 'essential' && count($this->selectedModules) !== 1) {
            $this->addError('selectedModules', 'Escolha o módulo que você quer usar.');

            return;
        }

        $this->step = 5;
    }

    public function planName(): string
    {
        return Tenant::planNameFor($this->selectedModules);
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

        $referrer = trim($this->referralCode) !== ''
            ? Tenant::where('referral_code', strtoupper(trim($this->referralCode)))->first()
            : null;

        $tenant = Tenant::query()->create([
            'name' => $this->name,
            'slug' => $slug,
            'subdomain' => $this->subdomain,
            'business_type' => $this->businessType ?: $verticalLabel,
            'status' => 'active',
            'trial_ends_at' => now()->addDays(14),
            'referred_by_tenant_id' => $referrer?->id,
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
            ['type' => 'address', 'icon' => 'map-pin', 'enabled' => false, 'position' => 0],
            ['type' => 'quick_quote', 'icon' => 'chat', 'enabled' => false, 'position' => 1],
            ['type' => 'client_area', 'icon' => 'user', 'enabled' => $hasClientAreaContent, 'position' => 2],
            in_array('scheduling', $this->selectedModules, true)
                ? ['type' => 'scheduling', 'icon' => 'calendar', 'enabled' => true, 'position' => 3]
                : null,
            in_array('catalog', $this->selectedModules, true)
                ? ['type' => 'catalog', 'icon' => 'shop', 'enabled' => true, 'position' => 4]
                : null,
            // Ungated (not tied to selectedModules, like address/quick_quote
            // above) -- starts disabled since there's nothing in it yet;
            // Portal\Hub only shows it once there's at least one active item.
            ['type' => 'portfolio', 'icon' => 'camera', 'enabled' => false, 'position' => 5],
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
