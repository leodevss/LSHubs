<?php

namespace App\Livewire\Admin\Settings;

use App\Support\SetupProgress;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Central de Configurações: um cartão por área (WhatsApp, Asaas, Hub,
 * Domínio, Módulos, Indique, Conta) com o status de cada uma, pra o
 * lojista ver de relance o que está pronto e o que falta.
 */
#[Layout('layouts.admin')]
class Index extends Component
{
    public bool $ready = false;

    /** O status do WhatsApp consulta o servidor -- carrega depois da página aparecer. */
    public function load(): void
    {
        $this->ready = true;
    }

    public function render()
    {
        $tenant = TenantContext::current();
        $whatsapp = $this->ready ? SetupProgress::whatsappConnected($tenant) : null;

        $steps = collect(SetupProgress::steps($tenant))
            ->map(fn ($s) => $s['key'] === 'whatsapp' && ! $this->ready ? [...$s, 'done' => false] : $s);

        if ($tenant->isLifetime()) {
            $account = ['Vitalício', 'ok', 'Sem mensalidade'];
        } elseif ($tenant->isOnTrial()) {
            $d = $tenant->trialDaysRemaining();
            $account = ['Teste grátis', $d <= 2 ? 'warn' : 'info', $d <= 0 ? 'Termina hoje' : "Faltam {$d} ".($d === 1 ? 'dia' : 'dias')];
        } elseif ($tenant->subscription_active_until && $tenant->subscription_active_until->isFuture()) {
            $account = ['Ativa', 'ok', 'Até '.$tenant->subscription_active_until->format('d/m/Y')];
        } else {
            $account = ['Vencida', 'warn', 'Renove pra continuar'];
        }

        $modules = $tenant->modules->count();

        $cards = [
            'Conversa com o cliente' => array_values(array_filter([
                [
                    'route' => 'admin.whatsapp.edit', 'icon' => 'whatsapp', 'title' => 'WhatsApp',
                    'desc' => 'Conexão, mensagens automáticas, resumo do dia e lembretes.',
                    'status' => match ($whatsapp) { null => ['Verificando...', 'muted'], true => ['Conectado', 'ok'], false => ['Desconectado', 'warn'] },
                    'meta' => $tenant->daily_summary_enabled ? 'Resumo diário ligado' : null,
                ],
                [
                    'route' => 'admin.hub-settings.edit', 'icon' => 'link', 'title' => 'Hub Digital',
                    'desc' => 'Logo, cores, capa, sobre e o Léo da sua página.',
                    'status' => filled($tenant->logo_path) ? ['Personalizado', 'ok'] : ['Sem logo', 'warn'],
                    'meta' => number_format((int) $tenant->hub_visits_count, 0, ',', '.').' visitas',
                ],
                [
                    'route' => 'admin.domain.edit', 'icon' => 'globe', 'title' => 'Domínio próprio',
                    'desc' => 'Use o seu endereço, tipo www.suaempresa.com.br.',
                    'status' => $tenant->hasVerifiedCustomDomain() ? ['Ativo', 'ok']
                        : (filled($tenant->custom_domain) ? ['Aguardando DNS', 'info'] : ($tenant->canUseCustomDomain() ? ['Não usado', 'muted'] : ['Premium', 'muted'])),
                    'meta' => $tenant->custom_domain ?: null,
                ],
            ])),
            'Dinheiro e plano' => array_values(array_filter([
                $tenant->hasModule('invoicing') ? [
                    'route' => 'admin.asaas.edit', 'icon' => 'coin', 'title' => 'Asaas',
                    'desc' => 'Gera PIX e boleto e o dinheiro cai na sua conta.',
                    'status' => $tenant->hasAsaasConfigured() ? ['Conectado', 'ok'] : ['Falta conectar', 'warn'],
                    'meta' => $tenant->hasAsaasConfigured() ? ($tenant->asaas_environment === 'sandbox' ? 'Modo teste' : 'Produção') : null,
                ] : null,
                [
                    'route' => 'admin.modules.edit', 'icon' => 'toggle', 'title' => 'Módulos',
                    'desc' => 'O que aparece na área do cliente: cobranças, agenda, catálogo...',
                    'status' => [$tenant->planName(), 'info'],
                    'meta' => $modules.' '.($modules === 1 ? 'módulo ativo' : 'módulos ativos'),
                ],
                [
                    'route' => 'admin.profile.edit', 'icon' => 'user-circle', 'title' => 'Minha conta',
                    'desc' => 'Dados da empresa, senha e pagamento da assinatura.',
                    'status' => [$account[0], $account[1]],
                    'meta' => $account[2],
                ],
                [
                    'route' => 'admin.referrals.index', 'icon' => 'gift', 'title' => 'Indique e ganhe',
                    'desc' => 'Indique o LSHubs e ganhe mensalidade grátis.',
                    'status' => ['Código '.$tenant->referral_code, 'muted'],
                    'meta' => ($n = $tenant->referrals()->count()) ? $n.' '.($n === 1 ? 'indicação' : 'indicações') : 'Nenhuma indicação ainda',
                ],
            ])),
        ];

        return view('livewire.admin.settings.index', [
            'tenant' => $tenant,
            'cards' => $cards,
            'steps' => $steps,
            'done' => $steps->where('done', true)->count(),
        ]);
    }
}
