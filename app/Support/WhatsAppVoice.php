<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Carbon;

/**
 * O "jeito de falar" das mensagens automáticas no WhatsApp: cumprimento
 * conforme a hora no Brasil, primeiro nome do cliente e o Léo se
 * apresentando em nome da loja -- pra soar como uma conversa, não um aviso
 * de sistema.
 */
class WhatsAppVoice
{
    /** "Bom dia" até 12h, "Boa tarde" até 18h, "Boa noite" depois (horário de Brasília). */
    public static function greeting(?Carbon $at = null): string
    {
        $hour = ($at ?? now())->copy()->setTimezone('America/Sao_Paulo')->hour;

        return $hour >= 5 && $hour < 12 ? 'Bom dia' : ($hour >= 12 && $hour < 18 ? 'Boa tarde' : 'Boa noite');
    }

    public static function firstName(string $name): string
    {
        $first = strtok(trim($name), ' ') ?: trim($name);

        return mb_convert_case(mb_strtolower($first), MB_CASE_TITLE);
    }

    /** "Boa tarde, Leonardo! Tudo bem? Aqui é o Léo, assistente virtual da Schappo." */
    public static function opening(Tenant $tenant, string $customerName): string
    {
        return self::greeting().', '.self::firstName($customerName).'! Tudo bem? '
            .'Aqui é o Léo, assistente virtual da '.$tenant->name.'.';
    }

    /** Prévia no painel: escapa o texto e mostra *negrito* e _itálico_ como o WhatsApp mostra. */
    public static function toHtml(string $text): string
    {
        $html = e($text);
        $html = preg_replace('/\*([^*\n]+)\*/u', '<b>$1</b>', $html);

        return preg_replace('/(?<![\w\/])_([^_\n]+)_(?![\w])/u', '<i>$1</i>', $html);
    }
}
