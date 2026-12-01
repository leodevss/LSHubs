<?php

namespace App\Livewire\Dev\Tenants;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dev')]
class Create extends Component
{
    public string $name = '';

    public string $subdomain = '';

    public string $planTier = 'standard';

    public string $adminName = '';

    public string $adminEmail = '';

    public string $adminPassword = '';

    public function save()
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'subdomain' => [
                'required', 'string', 'max:63',
                'regex:/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/',
                Rule::unique('tenants', 'subdomain'),
                Rule::notIn([config('ardesk.dev_subdomain')]),
            ],
            'planTier' => ['required', 'in:standard,premium'],
            'adminName' => ['required', 'string', 'max:255'],
            'adminEmail' => ['required', 'email', 'max:255', 'unique:users,email'],
            'adminPassword' => ['required', 'string', 'min:8'],
        ], [
            'subdomain.regex' => 'Só letras minúsculas, números e hífen (sem começar ou terminar com hífen).',
            'subdomain.not_in' => 'Esse subdomínio é reservado para o painel da LewSoft.',
        ]);

        $slug = Str::slug($this->name);
        if (Tenant::withTrashed()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::random(4);
        }

        $tenant = Tenant::query()->create([
            'name' => $this->name,
            'slug' => $slug,
            'subdomain' => $this->subdomain,
            'plan_tier' => $this->planTier,
            'status' => 'active',
            // Mesmo teste grátis do cadastro pelo site -- sem isso o lojista
            // criado aqui não conseguia nem entrar no painel dele.
            'trial_ends_at' => now()->addDays(14),
        ]);

        User::query()->create([
            'name' => $this->adminName,
            'email' => $this->adminEmail,
            'password' => $this->adminPassword,
            'type' => 'admin',
            'tenant_id' => $tenant->id,
        ]);

        return $this->redirectRoute('dev.tenants.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.dev.tenants.create');
    }
}
