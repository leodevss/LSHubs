<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Controle de cota do Módulo Assistente. Todos os chats (landing, cada Hub,
 * Léo) usam a MESMA chave do Gemini, então a cota grátis do Google é uma só:
 * além do limite de cada chat ($scope) existe um teto global por dia.
 */
class AssistantQuota
{
    /**
     * Reserva uma chamada ao Gemini. false = não chame a API agora.
     */
    public static function attempt(string $scope, int $scopeDailyLimit, int $perIpHourlyLimit): bool
    {
        $ipKey = "assistente-ip:{$scope}:".request()->ip();
        $scopeKey = self::dailyKey($scope);
        $globalKey = self::dailyKey('global');

        if (RateLimiter::tooManyAttempts($ipKey, $perIpHourlyLimit)
            || self::used($scopeKey) >= $scopeDailyLimit
            || self::used($globalKey) >= config('assistente.gemini.global_daily_limit')) {
            return false;
        }

        RateLimiter::hit($ipKey, 3600);
        self::increment($scopeKey);
        self::increment($globalKey);

        return true;
    }

    /** O Google respondeu 429: a cota acabou de verdade -- trava todo mundo até amanhã. */
    public static function exhaustForToday(): void
    {
        Cache::put(self::dailyKey('global'), PHP_INT_MAX, now()->endOfDay());
    }

    private static function dailyKey(string $scope): string
    {
        return "assistente-daily:{$scope}:".now()->toDateString();
    }

    private static function used(string $key): int
    {
        return (int) Cache::get($key, 0);
    }

    private static function increment(string $key): void
    {
        Cache::add($key, 0, now()->endOfDay());
        Cache::increment($key);
    }
}
