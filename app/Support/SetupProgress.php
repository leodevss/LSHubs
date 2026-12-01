<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Professional;
use App\Models\Service;
use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;

/**
 * Passos de configuração da conta do lojista -- usado pelo Dashboard e pelo
 * Léo (que conduz cada passo pela conversa: conectar WhatsApp, colar a chave
 * do Asaas, cadastrar cliente...). 'leo' diz como o Léo resolve aquele passo:
 * um cartão próprio dele ('whatsapp', 'asaas', 'customer') ou um link.
 */
class SetupProgress
{
    /**
     * @return array<int, array{key: string, label: string, description: string, done: bool, route: string, leo: ?string}>
     */
    public static function steps(Tenant $tenant, ?EvolutionApiClient $whatsapp = null): array
    {
        $whatsapp ??= app(EvolutionApiClient::class);

        $steps = [
            [
                'key' => 'hub',
                'label' => 'Personalize seu Hub Digital',
                'description' => 'Logo, cores e o link que você vai compartilhar com os clientes.',
                'done' => filled($tenant->logo_path) || filled($tenant->whatsapp_sender_number),
                'route' => 'admin.hub-settings.edit',
                'leo' => null,
            ],
            [
                'key' => 'modules',
                'label' => 'Escolha o que aparece pro cliente',
                'description' => 'Cobranças, agendamento, catálogo -- ative só o que faz sentido pro seu negócio.',
                'done' => $tenant->modules->isNotEmpty(),
                'route' => 'admin.modules.edit',
                'leo' => null,
            ],
            [
                'key' => 'whatsapp',
                'label' => 'Conecte seu WhatsApp',
                'description' => 'Pra mandar lembretes, avisos de cobrança e confirmações automaticamente.',
                'done' => self::whatsappConnected($tenant, $whatsapp),
                'route' => 'admin.whatsapp.edit',
                'leo' => 'whatsapp',
            ],
        ];

        if ($tenant->hasModule('invoicing')) {
            $steps[] = [
                'key' => 'asaas',
                'label' => 'Conecte o Asaas',
                'description' => 'Pra gerar PIX e boleto e receber direto na sua conta.',
                'done' => $tenant->hasAsaasConfigured(),
                'route' => 'admin.asaas.edit',
                'leo' => 'asaas',
            ];
        }

        if ($tenant->hasModule('scheduling')) {
            $steps[] = [
                'key' => 'services',
                'label' => 'Cadastre seus serviços',
                'description' => 'O que o cliente escolhe antes de marcar um horário.',
                'done' => Service::query()->exists(),
                'route' => 'admin.services.index',
                'leo' => null,
            ];
            $steps[] = [
                'key' => 'professionals',
                'label' => 'Cadastre seus profissionais e horários',
                'description' => 'Cada um com sua própria agenda de atendimento.',
                'done' => Professional::query()->exists(),
                'route' => 'admin.professionals.index',
                'leo' => null,
            ];
        }

        $steps[] = [
            'key' => 'customer',
            'label' => 'Cadastre seu primeiro cliente',
            'description' => 'Sem isso, ninguém consegue entrar na área do cliente ainda.',
            'done' => Customer::query()->exists(),
            'route' => 'admin.customers.create',
            'leo' => 'customer',
        ];

        return $steps;
    }

    /**
     * Guardado por 1 minuto: o progresso aparece em várias telas e o Léo
     * re-renderiza a cada mensagem -- consultar o servidor do WhatsApp toda
     * vez deixaria tudo lento. Quem conecta pelo Léo limpa o cache na hora.
     */
    public static function whatsappConnected(Tenant $tenant, ?EvolutionApiClient $whatsapp = null): bool
    {
        if (! config('services.evolution.url')) {
            return false;
        }

        return Cache::remember(self::whatsappCacheKey($tenant), 60, function () use ($tenant, $whatsapp) {
            try {
                return (($whatsapp ?? app(EvolutionApiClient::class))->status($tenant)['state'] ?? null) === 'open';
            } catch (\Throwable) {
                return false;
            }
        });
    }

    public static function whatsappCacheKey(Tenant $tenant): string
    {
        return 'setup-whatsapp-open:'.$tenant->id;
    }
}
