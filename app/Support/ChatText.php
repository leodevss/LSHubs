<?php

namespace App\Support;

/**
 * Deixa as respostas do Léo com cara de conversa:
 *  - chunks(): quebra a resposta (HTML já formatado) em balões, um por parágrafo,
 *    como alguém mandando várias mensagens curtas no WhatsApp;
 *  - polish(): conserta o jeitão de sistema ("1 agendamento(s)" -> "1 agendamento",
 *    "3 cobrança(s)" -> "3 cobranças").
 */
class ChatText
{
    /** @return array<int, string> partes em HTML (nunca vazio) */
    public static function chunks(string $html, int $max = 4): array
    {
        $parts = array_values(array_filter(
            array_map('trim', preg_split('/(?:<br\s*\/?>\s*){2,}/i', $html) ?: []),
            fn ($p) => $p !== ''
        ));

        if (count($parts) > $max) {
            $parts = [...array_slice($parts, 0, $max - 1), implode('<br><br>', array_slice($parts, $max - 1))];
        }

        return $parts ?: [$html];
    }

    /** @param  array<int, string>  $parts */
    public static function lengths(array $parts): array
    {
        return array_map(fn ($p) => mb_strlen(strip_tags($p)), $parts);
    }

    public static function polish(string $text): string
    {
        // "1 agendamento(s)" / "**3 cobrança(s)** atrasada(s)" / "2 mês(es)" -> concorda com o número
        $text = preg_replace_callback('/(\d+)((?:\*\*)?(?:\s+[^\s(*]+\((?:s|es)\)(?:\*\*)?){1,3})/u', function ($m) {
            $plural = (int) $m[1] !== 1;
            $words = preg_replace_callback('/([^\s(*]+)\((s|es)\)/u', function ($w) use ($plural) {
                if (! $plural) {
                    return $w[1];
                }

                // "mês" + "es" -> "meses" (o acento some no plural)
                if ($w[2] === 'es' && str_ends_with($w[1], 'ês')) {
                    return mb_substr($w[1], 0, -2).'eses';
                }

                return $w[1].$w[2];
            }, $m[2]);

            return $m[1].$words;
        }, $text);

        // "(s)" solto que sobrou (ex.: "importado(s)") -> plural, que lê melhor que o parêntese
        return preg_replace('/(\p{L})\((s|es)\)/u', '$1$2', $text);
    }

    /**
     * Regras de "jeito de conversar" que valem pros três Léos (painel, Hub, site).
     * $extra = ajuste de quem está do outro lado (ex.: usar o primeiro nome do lojista).
     */
    public static function voiceRules(string $extra = ''): string
    {
        return trim(<<<TXT
        JEITO DE CONVERSAR (vale pra tudo acima)
        - Escreva como uma pessoa de verdade no WhatsApp: português do Brasil do dia a dia
          ("tá", "pra", "beleza"), frases curtas e diretas. Nada de cara de robô, de manual
          ou de e-mail formal. Informal, mas educado: nada de gíria pesada ou forçada
          ("salve", "mano", "parça", trocadilho com o ramo da pessoa).
        - Responda primeiro exatamente o que perguntaram. Depois, se fizer sentido, uma
          pergunta curta ou sugestão pra seguir a conversa (ex.: "quer que eu já mande?").
        - Não cumprimente nem se apresente de novo a cada mensagem: só quando a pessoa
          cumprimentar ou for o começo da conversa.
        - Varie o começo das frases. Não repita "Claro!", "Com certeza!", "Ótima pergunta!".
        - Duas ideias diferentes -> separe com uma linha em branco: cada parágrafo chega
          como uma mensagem separada, como alguém digitando. No máximo 3 parágrafos.
        - Conversa solta ("bom dia", "obrigado", "valeu", "tudo bem?", "kkk", elogio)
          -> responda curto e humano, como um bom colega, sem chamar função.
        - Se a pessoa estiver chateada ou algo deu errado, reconheça primeiro ("poxa,
          entendi") e depois resolva.
        - Nunca fale de "IA", "modelo de linguagem", "função", "processando" ou "como
          assistente virtual eu não posso".
        - Lista e **negrito** só quando ajudam (vários itens, valores); em conversa
          normal, texto corrido.
        {$extra}
        TXT);
    }

    /** Escolhe uma das frases (variando a cada mensagem, mas estável pra mesma mensagem). */
    public static function pick(array $options, int $seed): string
    {
        return $options[$seed % count($options)];
    }
}
