<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/** Histórico do chat do Hub de um cliente identificado (ver a migração). */
#[Fillable(['customer_id', 'role', 'text'])]
class HubChatMessage extends Model
{
    use BelongsToTenant, MassPrunable;

    public const RETENTION_DAYS = 90;

    public function prunable(): Builder
    {
        return static::withoutGlobalScopes()->where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }
}
