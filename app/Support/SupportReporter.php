<?php

namespace App\Support;

use App\Mail\SupportReportReceived;
use App\Models\SupportReport;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * "Relatar problema" de qualquer Léo (painel da loja, Hub, lshubs.com): grava
 * o aviso pro painel.lshubs.com e manda e-mail pra equipe. Usado pelos três
 * chats, cada um com sua origem ($source) e seu limite anti-abuso.
 */
class SupportReporter
{
    /**
     * @param  array<int, array{role: string, text?: string, card?: array}>  $messages  a conversa do chat
     * @return SupportReport|string o relato criado, ou a mensagem de erro pro usuário
     */
    public static function report(string $source, string $description, array $messages, ?int $flagIndex, bool $includeChat, string $limitKey, int $maxPerHour, array $extra = []): SupportReport|string
    {
        $description = trim(mb_substr(strip_tags($description), 0, 1500));
        if ($description === '' && $flagIndex === null) {
            return 'Conta rapidinho o que aconteceu.';
        }

        $key = 'support-report:'.$limitKey;
        if (RateLimiter::tooManyAttempts($key, $maxPerHour)) {
            return 'Você já mandou vários avisos agora há pouco. A gente já está vendo!';
        }
        RateLimiter::hit($key, 3600);

        $transcript = null;
        if ($includeChat) {
            $transcript = collect($messages)
                ->reject(fn ($m) => ! in_array($m['role'] ?? '', ['user', 'model', 'assistant'], true))
                ->map(fn ($m, $i) => [
                    'role' => ($m['role'] ?? '') === 'user' ? 'user' : 'model',
                    'text' => mb_substr(trim(strip_tags((string) ($m['text'] ?? ''))) ?: '['.($m['card']['type'] ?? $m['type'] ?? 'cartão').']', 0, 600),
                    'flagged' => $i === $flagIndex,
                ])
                ->slice(-16)->values()->all();
        }

        $report = SupportReport::query()->create([
            'source' => $source,
            'message' => $description !== '' ? $description : 'O Léo respondeu errado (resposta marcada na conversa).',
            'transcript' => $transcript,
            'tenant_id' => $extra['tenant_id'] ?? null,
            'user_id' => $extra['user_id'] ?? null,
            'contact' => isset($extra['contact']) && trim((string) $extra['contact']) !== '' ? mb_substr(strip_tags(trim((string) $extra['contact'])), 0, 120) : null,
        ]);

        try {
            if ($emails = self::recipients()) {
                Mail::to($emails)->queue(new SupportReportReceived($report));
            }
        } catch (Throwable $e) {
            Log::warning('Falha ao enfileirar e-mail do relato #'.$report->id.': '.$e->getMessage());
        }

        return $report;
    }

    /**
     * SUPPORT_EMAIL no .env manda pra um endereço fixo; sem ele, vai pros
     * usuários do painel interno com e-mail de verdade (nunca @example.*).
     *
     * @return array<int, string>
     */
    public static function recipients(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) config('ardesk.support_email')))))
            ?: User::query()->where('type', 'dev')->pluck('email')
                ->filter(fn ($e) => $e && ! preg_match('/@example\.(com|org|net)$/i', $e))->values()->all();
    }
}
