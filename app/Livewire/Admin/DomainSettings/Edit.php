<?php

namespace App\Livewire\Admin\DomainSettings;

use App\Support\TenantContext;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Domínio próprio é recurso Premium (ver Tenant::canUseCustomDomain()). A
 * verificação aqui só confere DNS (registro A apontando pro IP do servidor)
 * -- é segura de rodar a partir de uma ação do lojista porque só faz uma
 * consulta de leitura, sem tocar em nada do servidor.
 *
 * Depois de verificado, ainda falta um passo manual (fora do app, por quem
 * administra o servidor): liberar o domínio no Apache e emitir o certificado
 * HTTPS -- ver App\Console\Commands\ProvisionCustomDomain. Não dá pra rodar
 * isso a partir de uma requisição web com segurança (precisa de root).
 */
#[Layout('layouts.admin')]
class Edit extends Component
{
    public string $customDomain = '';

    public ?string $verifiedAt = null;

    public ?string $verificationError = null;

    public function mount(): void
    {
        $this->carregarDominio();
    }

    private function carregarDominio(): void
    {
        $tenant = TenantContext::current();
        $this->customDomain = (string) $tenant->custom_domain;
        $this->verifiedAt = $tenant->custom_domain_verified_at?->format('d/m/Y H:i');
    }

    public function save(): void
    {
        $tenant = TenantContext::current();

        if (! $tenant->canUseCustomDomain()) {
            return;
        }

        $domain = strtolower(trim($this->customDomain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = rtrim($domain, '/');

        $baseDomain = config('ardesk.base_domain');

        $rules = [
            'required', 'string', 'max:255',
            'regex:/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/',
            Rule::unique('tenants', 'custom_domain')->ignore($tenant->id),
            Rule::notIn([$baseDomain, config('ardesk.dev_subdomain').'.'.$baseDomain]),
        ];

        $validator = validator(
            ['customDomain' => $domain],
            ['customDomain' => $rules],
            [
                'customDomain.regex' => 'Digite só o domínio, sem "http://" ou barras -- ex: minhaloja.com.br.',
                'customDomain.unique' => 'Esse domínio já está em uso por outra loja.',
                'customDomain.not_in' => 'Esse domínio é reservado pelo próprio LSHubs.',
            ]
        );

        if ($validator->fails()) {
            $this->addError('customDomain', $validator->errors()->first('customDomain'));

            return;
        }

        // Trocar o domínio invalida qualquer verificação anterior -- o
        // Apache/certificado ainda estão configurados pro domínio antigo.
        $tenant->update([
            'custom_domain' => $domain,
            'custom_domain_verified_at' => null,
        ]);

        $this->carregarDominio();
        $this->verificationError = null;
        $this->dispatch('domain-saved');
    }

    public function remover(): void
    {
        TenantContext::current()->update([
            'custom_domain' => null,
            'custom_domain_verified_at' => null,
        ]);

        $this->carregarDominio();
        $this->verificationError = null;
        $this->dispatch('domain-saved');
    }

    /**
     * Só consulta o DNS público (leitura) -- nunca mexe no servidor. Compara
     * o registro A do domínio com o IP desta VM (config('ardesk.server_ip')).
     */
    public function verificar(): void
    {
        $tenant = TenantContext::current();
        $domain = $tenant->custom_domain;

        if (! $domain) {
            return;
        }

        $this->verificationError = null;
        $expectedIp = config('ardesk.server_ip');

        $records = @dns_get_record($domain, DNS_A);

        if ($records === false || empty($records)) {
            $this->verificationError = 'Não encontramos nenhum registro A pra esse domínio ainda. DNS pode levar algumas horas pra propagar depois de configurado.';

            return;
        }

        $ips = array_column($records, 'ip');

        if (! in_array($expectedIp, $ips, true)) {
            $this->verificationError = 'O domínio já responde, mas ainda não aponta pro IP correto ('.$expectedIp.'). Encontramos: '.implode(', ', $ips).'.';

            return;
        }

        $tenant->update(['custom_domain_verified_at' => now()]);
        $this->carregarDominio();
        $this->dispatch('domain-verified');
    }

    public function render()
    {
        return view('livewire.admin.domain-settings.edit', [
            'tenant' => TenantContext::current(),
            'serverIp' => config('ardesk.server_ip'),
        ]);
    }
}
