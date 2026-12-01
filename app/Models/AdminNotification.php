<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Aviso do sininho do painel (ver a migração). */
#[Fillable(['tenant_id', 'type', 'title', 'body', 'url', 'read_at'])]
class AdminNotification extends Model
{
    use BelongsToTenant;

    /** Tipos que tocam o som (se o lojista ligou): coisa pra agir agora. */
    public const LOUD = ['order', 'appointment'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /**
     * Cria o aviso pra loja atual. Nunca derruba quem chamou: um aviso que
     * falhou não pode impedir o pedido, o agendamento ou o webhook.
     */
    public static function notify(string $type, string $title, ?string $body = null, ?string $url = null): void
    {
        try {
            $tenant = TenantContext::current();
            if (! $tenant) {
                return;
            }
            static::query()->create([
                'tenant_id' => $tenant->id,
                'type' => $type,
                'title' => mb_substr($title, 0, 120),
                'body' => $body !== null ? mb_substr($body, 0, 255) : null,
                'url' => $url,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
