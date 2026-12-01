<?php

namespace App\Livewire\Portal;

use App\Models\HubLink;
use App\Models\PortfolioItem;
use App\Models\Product;
use App\Models\Service;
use App\Models\Professional;
use App\Models\Tenant;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal', ['wide' => true])]
class Hub extends Component
{
    public bool $showQuoteForm = false;

    public string $quoteName = '';

    public string $quoteCity = '';

    public string $quoteMessage = '';

    /**
     * mount() runs once per page load (unlike render(), which also fires on
     * every subsequent Livewire update, e.g. opening the quote form) -- a
     * simple running total, not deduped per visitor/session.
     */
    public function mount(): void
    {
        TenantContext::current()->increment('hub_visits_count');
        \App\Support\HubVisits::record(TenantContext::current(), request()->userAgent());
    }

    public function toggleQuoteForm(): void
    {
        $this->showQuoteForm = ! $this->showQuoteForm;
    }

    public function sendQuote()
    {
        $this->validate([
            'quoteName' => ['required', 'string', 'max:255'],
            'quoteCity' => ['nullable', 'string', 'max:255'],
            'quoteMessage' => ['required', 'string', 'max:1000'],
        ]);

        $tenant = TenantContext::current();
        $number = preg_replace('/\D/', '', (string) $tenant->whatsapp_sender_number);

        // No phone field to collect -- WhatsApp itself already shows the
        // lojista who's messaging (that's the whole point of routing this
        // through wa.me instead of a generic contact form). City is optional
        // and worth knowing upfront -- e.g. a service area check -- so it's
        // its own line only when filled in, not baked into the name line.
        $text = "Olá! Meu nome é {$this->quoteName}"
            .($this->quoteCity ? ", de {$this->quoteCity}" : '')
            .".\n\nGostaria de um orçamento:\n{$this->quoteMessage}";

        return redirect()->away('https://wa.me/'.$number.'?text='.urlencode($text));
    }

    public function render()
    {
        $tenant = TenantContext::current();

        $links = HubLink::query()->where('enabled', true)->orderBy('position')->get()
            ->filter(function (HubLink $link) use ($tenant) {
                return match ($link->type) {
                    'address' => $tenant->hasCoordinates(),
                    'quick_quote' => filled($tenant->whatsapp_sender_number),
                    'scheduling' => $tenant->hasModule('scheduling'),
                    'catalog' => $tenant->hasModule('catalog'),
                    'portfolio' => PortfolioItem::query()->where('active', true)->exists(),
                    default => true,
                };
            });

        return view('livewire.portal.hub', [
            'tenant' => $tenant,
            'links' => $links,
            'theme' => HubTheme::current(),
            'clientAreaUrl' => Auth::guard('portal')->check() ? route('portal.dashboard') : route('portal.login'),
            'clientAreaDescription' => $this->clientAreaDescription($tenant),
            // Scheduling is public -- a visitor browses services/professionals/
            // times freely and is only asked to identify at the moment they
            // confirm a slot, so this never needs to detour through the CPF
            // login wall first.
            'schedulingUrl' => route('portal.scheduling.index'),
            'catalogUrl' => route('portal.catalog.index'),
            'portfolioUrl' => route('portal.portfolio.index'),
            'openNow' => $this->isOpenNow($tenant),
            // Vitrine do computador (perfil de rede social): o conteúdo de verdade da
            // loja na página, em vez de só botões. No celular essas seções não aparecem.
            'featuredProducts' => $tenant->hasModule('catalog')
                ? Product::query()->where('active', true)->orderByRaw('photo_path is null')->orderBy('position')->limit(8)->get()
                : collect(),
            'featuredWork' => PortfolioItem::query()->where('active', true)->whereNotNull('photo_path')->orderBy('position')->limit(6)->get(),
            'rating' => $tenant->reviews_enabled
                ? (function () { $q = \App\Models\Review::query()->approved(); $n = (clone $q)->count();

                    return $n ? ['avg' => round((float) $q->avg('rating'), 1), 'count' => $n] : null; })()
                : null,
            'openingHours' => \App\Support\BusinessKnowledge::openingHours($tenant),
            'featuredServices' => $tenant->hasModule('scheduling')
                ? Service::query()->where('active', true)->orderBy('position')->limit(6)->get()
                : collect(),
        ])->layoutData([
            // Hub repaginado (com o Léo): capa de ponta a ponta, sem o cabeçalho pequeno.
            'immersive' => (bool) $tenant->hub_assistant_enabled,
        ]);
    }

    /**
     * null when there's nothing to check against at all (no Agendamento, or
     * no profissional ativo com QUALQUER horário cadastrado, em qualquer
     * dia) -- the badge only shows up when we can actually answer the
     * question, never a guess. true/false otherwise: whether ANY active
     * professional is working right this minute (not on their lunch break),
     * which is what "aberto" means from a visitor's point of view.
     *
     * Importante: "closed" inclui um dia sem horário cadastrado (ex.: loja
     * só abre seg-sex, hoje é sábado) -- isso É uma resposta conhecida
     * ("fechado hoje"), não motivo pra esconder o selo. $hasAnyScheduleData
     * só fica false quando NENHUM profissional tem NENHUM dia configurado.
     */
    private function isOpenNow(Tenant $tenant): ?bool
    {
        if (! $tenant->hasModule('scheduling')) {
            return null;
        }

        $professionals = Professional::query()->where('active', true)->get();

        if ($professionals->isEmpty()) {
            return null;
        }

        $now = now();
        $dayKey = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'][$now->dayOfWeekIso - 1];
        $hasAnyScheduleData = false;

        foreach ($professionals as $professional) {
            if (filled($professional->working_hours)) {
                $hasAnyScheduleData = true;
            }

            if (! $professional->isAvailableOn($now)) {
                continue;
            }

            $hours = $professional->working_hours[$dayKey] ?? null;

            if (! $hours || empty($hours['open']) || empty($hours['close'])) {
                continue;
            }

            $open = $now->copy()->setTimeFromTimeString($hours['open']);
            $close = $now->copy()->setTimeFromTimeString($hours['close']);

            if ($now->lt($open) || $now->gt($close)) {
                continue;
            }

            $onBreak = ! empty($hours['break_start']) && ! empty($hours['break_end'])
                && $now->gte($now->copy()->setTimeFromTimeString($hours['break_start']))
                && $now->lt($now->copy()->setTimeFromTimeString($hours['break_end']));

            if (! $onBreak) {
                return true;
            }
        }

        return $hasAnyScheduleData ? false : null;
    }

    /**
     * The "Área do Cliente" Hub button always exists, but what it's FOR
     * varies a lot by business: a salão with only Agendamento active has
     * nothing to do with cobranças, so the copy shouldn't imply billing is
     * what's waiting behind it.
     */
    private function clientAreaDescription(Tenant $tenant): string
    {
        $hasInvoicing = $tenant->hasModule('invoicing');
        $hasScheduling = $tenant->hasModule('scheduling');

        return match (true) {
            $hasInvoicing && $hasScheduling => 'Cobranças, agendamento e muito mais',
            $hasInvoicing => 'Veja suas cobranças e pagamentos',
            $hasScheduling => 'Veja seus agendamentos e seu histórico',
            default => 'Sua área exclusiva',
        };
    }
}
