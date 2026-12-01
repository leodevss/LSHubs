<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['titulo', 'tipo', 'segmento', 'corpo', 'ordem'])]
class MessageTemplate extends Model
{
    public static function tipos(): array
    {
        return ['abordagem' => 'Abordagem', 'objecao' => 'Resposta a objeção'];
    }

    /** Placeholders que o usuário pode usar no corpo do template. */
    public static function placeholders(): array
    {
        return [
            '{{nome}}', '{{gancho}}', '{{cidade}}', '{{saudacao}}',
            '{{#gancho}}...{{/gancho}}', '{{^gancho}}...{{/gancho}}',
        ];
    }

    /**
     * "Bom dia" / "Boa tarde" / "Boa noite" conforme o horário -- o servidor
     * roda em UTC, então precisa converter pro horário de Brasília antes de
     * olhar a hora, senão fica sistematicamente 3h errado (ex.: 14h em SP
     * vira 17h em UTC, cairia em "boa noite" por engano).
     */
    public static function saudacaoAtual(): string
    {
        $hora = now()->timezone('America/Sao_Paulo')->hour;

        return match (true) {
            $hora >= 5 && $hora < 12 => 'Bom dia',
            $hora >= 12 && $hora < 18 => 'Boa tarde',
            default => 'Boa noite',
        };
    }

    /**
     * {{gancho}} sozinho quebra a mensagem quando o prospect não tem gancho
     * cadastrado (vira "Reparei que ." com espaço sobrando) -- os blocos
     * {{#gancho}}...{{/gancho}} (só aparece se tiver gancho) e
     * {{^gancho}}...{{/gancho}} (só aparece se NÃO tiver) resolvem isso,
     * deixando escrever uma frase alternativa em vez de um buraco na frase.
     */
    public function renderPara(Prospect $prospect): string
    {
        $temGancho = filled($prospect->gancho);

        $corpo = preg_replace_callback(
            '/\{\{#gancho\}\}(.*?)\{\{\/gancho\}\}/s',
            fn (array $m) => $temGancho ? $m[1] : '',
            $this->corpo
        );

        $corpo = preg_replace_callback(
            '/\{\{\^gancho\}\}(.*?)\{\{\/gancho\}\}/s',
            fn (array $m) => $temGancho ? '' : $m[1],
            $corpo
        );

        $texto = strtr($corpo, [
            '{{nome}}' => $prospect->nome_negocio,
            '{{gancho}}' => $prospect->gancho ?? '',
            '{{cidade}}' => $prospect->cidade ?? '',
            '{{saudacao}}' => self::saudacaoAtual(),
        ]);

        // Remover um bloco deixa espaço duplo onde ele estava -- colapsa
        // pra não vazar esse detalhe de implementação na mensagem final.
        return trim(preg_replace('/ {2,}/', ' ', $texto));
    }
}
