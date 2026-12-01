<?php

namespace App\Support;

use Exception;
use Illuminate\Support\Facades\Http;

/**
 * Cliente mínimo da API do Google Gemini (generateContent, REST).
 *
 * Compartilhado pelos três pontos do Módulo Assistente (landing, Hub, Léo).
 * Nunca mande dado pessoal de cliente por aqui no free tier -- ver o
 * comentário em config/assistente.php.
 */
class GeminiClient
{
    public static function isConfigured(): bool
    {
        return filled(config('assistente.gemini.key'));
    }

    /**
     * @param  array<int, array{role: 'user'|'model', text: string}>  $history
     * @return string O texto da resposta do modelo.
     *
     * @throws GeminiQuotaException quando o Google devolve 429 (cota grátis esgotada).
     * @throws Exception em qualquer outra falha.
     */
    public static function generate(string $systemPrompt, array $history, int $maxOutputTokens = 800): string
    {
        $result = self::request($systemPrompt, $history, [], $maxOutputTokens);

        if ($result['text'] === '') {
            throw new Exception('Gemini: resposta vazia.');
        }

        return $result['text'];
    }

    /**
     * Function calling: o modelo devolve OU texto OU qual função chamar (com
     * argumentos). Quem chama executa a função localmente -- o resultado NÃO
     * volta pro modelo (economiza cota e mantém dado de cliente fora do Google).
     *
     * @param  array<int, array{name: string, description: string, parameters?: array}>  $functions
     * @return array{text: string, call: ?array{name: string, args: array}}
     */
    public static function generateWithTools(string $systemPrompt, array $history, array $functions, int $maxOutputTokens = 600): array
    {
        return self::request($systemPrompt, $history, $functions, $maxOutputTokens);
    }

    /** @return array{text: string, call: ?array{name: string, args: array}} */
    private static function request(string $systemPrompt, array $history, array $functions, int $maxOutputTokens): array
    {
        $key = config('assistente.gemini.key');

        if (! $key) {
            throw new Exception('Configure GEMINI_API_KEY no .env (Google AI Studio -> Get API key).');
        }

        $model = config('assistente.gemini.model');

        $payload = [
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => array_map(fn (array $m) => [
                'role' => $m['role'],
                'parts' => [['text' => $m['text']]],
            ], $history),
            'generationConfig' => [
                'temperature' => $functions ? 0.2 : 0.6,
                'maxOutputTokens' => $maxOutputTokens,
            ],
        ];

        if ($functions) {
            $payload['tools'] = [['functionDeclarations' => $functions]];
            $payload['toolConfig'] = ['functionCallingConfig' => ['mode' => 'AUTO']];
        }

        $response = self::post($key, $model, $payload);

        if ($response->status() === 429) {
            throw new GeminiQuotaException('Gemini: cota esgotada (429).');
        }

        if ($response->failed()) {
            throw new Exception('Gemini: '.($response->json('error.message') ?? 'erro HTTP '.$response->status()));
        }

        $parts = collect($response->json('candidates.0.content.parts', []));
        $call = $parts->pluck('functionCall')->filter()->first();
        $text = trim($parts->pluck('text')->filter()->implode(''));

        if ($text === '' && ! $call) {
            // Bloqueio por safety, MAX_TOKENS sem texto etc.
            throw new Exception('Gemini: resposta vazia ('.($response->json('candidates.0.finishReason') ?? 'sem candidato').').');
        }

        return [
            'text' => $text,
            'call' => $call ? ['name' => (string) $call['name'], 'args' => (array) ($call['args'] ?? [])] : null,
        ];
    }

    /**
     * O Google às vezes deixa uma chamada parada por 20s+ (ou devolve 503)
     * enquanto a próxima responde em 2s. Em vez de esperar o tempo todo,
     * desiste da primeira depois de alguns segundos e tenta mais uma vez.
     */
    private static function post(string $key, string $model, array $payload): \Illuminate\Http\Client\Response
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
        $total = (int) config('assistente.gemini.timeout');
        $first = min((int) config('assistente.gemini.first_try_timeout', 9), $total);

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $key])->connectTimeout(5)->timeout($first)->post($url, $payload);

            if (! in_array($response->status(), [500, 502, 503, 504], true)) {
                return $response;
            }
        } catch (\Illuminate\Http\Client\ConnectionException) {
            // travou: tenta de novo abaixo
        }

        return Http::withHeaders(['x-goog-api-key' => $key])->connectTimeout(5)->timeout($total)->post($url, $payload);
    }
}
