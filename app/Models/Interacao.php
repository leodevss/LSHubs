<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['prospect_id', 'canal', 'direcao', 'conteudo', 'data'])]
class Interacao extends Model
{
    // Laravel's pluralizer não reconhece "interacao" -> "interacoes" (só sabe
    // inglês), então o nome da tabela precisa ser explícito.
    protected $table = 'interacoes';

    protected function casts(): array
    {
        return [
            'data' => 'datetime',
        ];
    }

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class);
    }

    public static function canais(): array
    {
        return [
            'whatsapp' => 'WhatsApp',
            'instagram' => 'Instagram',
            'presencial' => 'Presencial',
            'telefone' => 'Telefone',
        ];
    }

    public static function direcoes(): array
    {
        return ['enviada' => 'Enviada', 'recebida' => 'Recebida'];
    }
}
