<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Problema relatado por um lojista (ver a migração). Sem escopo de tenant: é do suporte da plataforma. */
#[Fillable(['tenant_id', 'user_id', 'contact', 'source', 'message', 'transcript', 'status', 'dev_note', 'resolved_at'])]
class SupportReport extends Model
{
    protected function casts(): array
    {
        return [
            'transcript' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** De onde veio o aviso, pra mostrar no painel. */
    public static function sources(): array
    {
        return ['leo' => 'Léo do painel da loja', 'hub' => 'Léo do Hub (cliente da loja)', 'landing' => 'Léo do lshubs.com (visitante)'];
    }

    public static function openCount(): int
    {
        return static::query()->where('status', 'aberto')->count();
    }
}
