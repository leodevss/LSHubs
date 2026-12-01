<?php

namespace App\Livewire\Portal\Portfolio;

use App\Models\HubLink;
use App\Models\PortfolioItem;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Portfólio público. Serve tanto pra galeria de trabalhos (fotos, pouco
 * texto) quanto pra guias/dúvidas (texto longo com listas e preços) -- o
 * layout se adapta sozinho ao conteúdo. A leitura abre no próprio navegador
 * (Alpine), com ?ver=ID na URL pra dar pra compartilhar e o "voltar" do
 * celular fechar a leitura.
 */
#[Layout('layouts.portal', ['wide' => true])]
class Index extends Component
{
    public function render()
    {
        $tenant = TenantContext::current();
        $items = PortfolioItem::query()->where('active', true)->orderBy('position')->get()
            ->map(fn (PortfolioItem $item) => $this->present($item))->values();

        // Guia = a maioria dos itens é texto de verdade; senão, galeria.
        $isGuide = $items->isNotEmpty() && $items->where('isGuide', true)->count() * 2 >= $items->count();
        $link = HubLink::query()->where('type', 'portfolio')->first();
        $whatsapp = preg_replace('/\D/', '', (string) $tenant->whatsapp_sender_number);

        return view('livewire.portal.portfolio.index', [
            'theme' => HubTheme::current(),
            'tenant' => $tenant,
            'items' => $items,
            'isGuide' => $isGuide,
            'pageTitle' => trim((string) $link?->label) ?: ($isGuide ? 'Guias e dúvidas' : 'Portfólio'),
            'pageSubtitle' => trim((string) $link?->description) ?: ($isGuide ? 'Tudo explicado, sem letra miúda.' : 'Alguns dos nossos trabalhos.'),
            'whatsapp' => $whatsapp ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    private function present(PortfolioItem $item): array
    {
        $blocks = collect($item->descriptionBlocks())->map(function (array $block) {
            if ($block['type'] !== 'list') {
                return $block;
            }

            // "9.000 BTUs: R$ 149,90" vira linha de tabela (rótulo | valor).
            $rows = collect($block['items'])->map(function (string $text) {
                if (preg_match('/^(.{2,80}?):\s+(.{1,34})$/u', $text, $m)) {
                    return ['label' => $m[1], 'value' => rtrim($m[2], '.')];
                }

                return ['label' => $text, 'value' => null];
            });

            $block['table'] = $rows->whereNotNull('value')->count() * 10 >= $rows->count() * 6;
            $block['rows'] = $rows->all();

            return $block;
        })->all();

        $text = (string) $item->description;
        $words = preg_match_all('/\pL+/u', $text);
        $all = collect($blocks);
        $excerpt = data_get($all->first(fn ($b) => $b['type'] !== 'list'), 'text')
            ?: $all->flatMap(fn ($b) => $b['items'] ?? [])->take(3)->implode(' · ')
            ?: $all->pluck('text')->filter()->implode(' · ');

        return [
            'id' => $item->id,
            'title' => $item->title,
            'photos' => $item->photoUrls(),
            'thumb' => $item->photoThumbUrl(),
            'blocks' => $blocks,
            'excerpt' => \Illuminate\Support\Str::limit($excerpt, 150),
            'minutes' => max(1, (int) ceil($words / 200)),
            'isGuide' => mb_strlen($text) >= 160,
        ];
    }
}
