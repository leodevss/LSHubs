<?php

namespace App\Support;

use App\Models\PortfolioItem;
use App\Models\Professional;
use App\Models\Tenant;
use Illuminate\Support\Collection;

/**
 * Tudo que a empresa publicou e que o Léo do Hub precisa saber pra tirar
 * dúvida: os guias/textos do Portfólio (como funciona, preços, condições) e o
 * horário de atendimento. Só conteúdo público que o próprio lojista escreveu
 * pra mostrar a qualquer visitante -- nenhum dado de cliente passa por aqui.
 */
class BusinessKnowledge
{
    /** Teto do texto dos guias no prompt (cota grátis do Gemini). */
    private const GUIDES_MAX_CHARS = 9000;

    private const GUIDE_MAX_CHARS = 3000;

    /** @return Collection<int, PortfolioItem> */
    public static function guides(): Collection
    {
        return PortfolioItem::query()->where('active', true)->orderBy('position')->get()
            ->filter(fn (PortfolioItem $item) => mb_strlen(trim((string) $item->description)) >= 40)
            ->values();
    }

    /** Guias em texto corrido, cada um com a marcação [[guia_ID]] pro botão "ver guia". */
    public static function guidesText(): string
    {
        $budget = self::GUIDES_MAX_CHARS;
        $parts = [];

        foreach (self::guides() as $item) {
            $body = mb_substr(preg_replace("/\n{3,}/", "\n\n", trim((string) $item->description)), 0, min(self::GUIDE_MAX_CHARS, $budget));

            if ($body === '') {
                break;
            }

            $parts[] = "### {$item->title} (botão: [[guia_{$item->id}]])\n{$body}";
            $budget -= mb_strlen($body);

            if ($budget <= 200) {
                break;
            }
        }

        return implode("\n\n", $parts);
    }

    /**
     * Horário de atendimento juntando a agenda de todos os profissionais
     * ativos, ex: "Seg a Sex: 08:00 às 18:00; Sáb: 08:00 às 12:00; Dom: fechado".
     */
    public static function openingHours(Tenant $tenant): ?string
    {
        if (! $tenant->hasModule('scheduling')) {
            return null;
        }

        $days = ['mon' => 'Seg', 'tue' => 'Ter', 'wed' => 'Qua', 'thu' => 'Qui', 'fri' => 'Sex', 'sat' => 'Sáb', 'sun' => 'Dom'];
        $hours = [];

        foreach (Professional::query()->where('active', true)->get() as $professional) {
            foreach ((array) $professional->working_hours as $day => $slot) {
                if (! isset($days[$day]) || empty($slot['open']) || empty($slot['close'])) {
                    continue;
                }
                $hours[$day] = [
                    min($hours[$day][0] ?? $slot['open'], $slot['open']),
                    max($hours[$day][1] ?? $slot['close'], $slot['close']),
                ];
            }
        }

        if ($hours === []) {
            return null;
        }

        // Agrupa dias seguidos com o mesmo horário: "Seg a Sex: 08:00 às 18:00".
        $groups = [];
        foreach (array_keys($days) as $day) {
            $label = isset($hours[$day]) ? "{$hours[$day][0]} às {$hours[$day][1]}" : 'fechado';
            $last = array_key_last($groups);

            if ($last !== null && $groups[$last]['label'] === $label) {
                $groups[$last]['to'] = $day;
            } else {
                $groups[] = ['from' => $day, 'to' => $day, 'label' => $label];
            }
        }

        return collect($groups)->map(fn ($g) => ($g['from'] === $g['to'] ? $days[$g['from']] : $days[$g['from']].' a '.$days[$g['to']]).': '.$g['label'])
            ->implode('; ');
    }
}
