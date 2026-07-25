<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\Log;

/**
 * Single seam for sending WhatsApp messages, backed by the self-hosted
 * Evolution API. Falls back to logging (instead of failing loudly) if the
 * tenant hasn't connected a WhatsApp number yet, since a reminder run
 * shouldn't blow up just because one lojista hasn't set this up.
 */
class WhatsAppNotifier
{
    public function __construct(private readonly EvolutionApiClient $client) {}

    public function send(Tenant $tenant, string $toPhone, string $message): void
    {
        $status = $this->client->status($tenant);

        if (($status['state'] ?? null) !== 'open') {
            Log::info('[WhatsApp não conectado] Mensagem não enviada -- lojista ainda não conectou um número.', [
                'tenant_id' => $tenant->id,
                'to' => $toPhone,
                'message' => $message,
            ]);

            return;
        }

        $sent = $this->client->sendText($tenant, $toPhone, $message);

        if (! $sent) {
            Log::warning('[WhatsApp] Falha ao enviar mensagem via Evolution API.', [
                'tenant_id' => $tenant->id,
                'to' => $toPhone,
            ]);
        }
    }
}
