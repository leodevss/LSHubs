{{--
    Hub repaginado (lojista com o Léo ligado): layout aberto de página de marca
    -- capa, logo + frase, nome, especialidades, contatos em pílulas finas, o
    Léo no centro e atalhos numa linha só. Ícones de traço fino (_lux-icon),
    sem emoji. Lojas sem o Léo continuam com o Hub clássico (resto de hub.blade.php).
--}}
@php
    $fg = $theme['foreground'];
    $btn = $theme['button'];
    $bg = $theme['background'];
    $display = "font-family: 'Nunito', ui-rounded, system-ui, sans-serif;";
    $glass = "background-color: color-mix(in srgb, {$fg} 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 11%, transparent);";
    $whatsapp = preg_replace('/\D/', '', (string) $tenant->whatsapp_sender_number);
    $instagramIsPrimary = $tenant->usesInstagramAsPrimaryName();
    $displayName = $instagramIsPrimary ? '@'.$tenant->instagram_handle : $tenant->name;
    $mapsUrl = $tenant->mapsUrl();

    // WhatsApp, endereço e orçamento já viraram as pílulas do cabeçalho --
    // os atalhos ficam só com o resto, pra não repetir.
    $shortcuts = $links->map(fn ($link) => match ($link->type) {
        'client_area' => ['label' => $link->label ?: 'Área do cliente', 'url' => $clientAreaUrl, 'lux' => 'user', 'hub' => null, 'external' => false],
        'scheduling' => ['label' => $link->label ?: 'Agendar', 'url' => $schedulingUrl, 'lux' => 'calendar', 'hub' => null, 'external' => false],
        'catalog' => ['label' => $link->label ?: 'Catálogo', 'url' => $catalogUrl, 'lux' => 'bag', 'hub' => null, 'external' => false],
        'portfolio' => ['label' => $link->label ?: 'Trabalhos', 'url' => $portfolioUrl, 'lux' => null, 'hub' => $link->icon ?? 'camera', 'external' => false],
        'custom' => ['label' => $link->label ?: 'Link', 'url' => $link->url, 'lux' => null, 'hub' => $link->icon ?: 'star', 'external' => true],
        default => null,
    })->filter()->values();

    // Atalhos do celular: 3 por "página" ao arrastar
    $pages = (int) ceil(($shortcuts->count() + 1) / 3);
    $showPrices = (bool) $tenant->catalog_show_prices;
    $money = fn ($v) => 'R$ '.number_format((float) $v, 2, ',', '.');
    $card = "background-color: color-mix(in srgb, {$fg} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 10%, transparent);";
@endphp

<div class="mx-auto max-w-xl pb-4 lg:max-w-none" x-data="{ copied: false, share() {
        const data = { title: @js($tenant->name), url: window.location.href };
        if (navigator.share) { navigator.share(data).catch(() => {}); return; }
        navigator.clipboard?.writeText(data.url); this.copied = true; setTimeout(() => this.copied = false, 2000);
     } }">
    <style>
        @keyframes lshubs-cover-drift { from { transform: scale(1.08); } to { transform: scale(1); } }
        .lshubs-cover-img { animation: lshubs-cover-drift 2.4s cubic-bezier(0.16, 1, 0.3, 1) both; }
        @media (prefers-reduced-motion: reduce) { .lshubs-cover-img { animation: none; } }
    </style>

    {{-- Capa --}}
    <div class="relative h-56 sm:h-72 lg:h-[20rem] 2xl:h-[24rem] overflow-hidden sm:rounded-[2rem]">
        @if ($tenant->hubCoverUrl())
            <img src="{{ $tenant->hubCoverUrl() }}" alt="" class="lshubs-cover-img absolute inset-0 h-full w-full object-cover">
            <div class="absolute inset-0" style="background: linear-gradient(to bottom, rgba(0,0,0,0.30) 0%, transparent 30%, transparent 50%, {{ $bg }} 100%);"></div>
        @else
            {{-- Sem foto: degradê suave na cor da marca, com um brilho -- sem pontilhado --}}
            <div class="absolute inset-0" style="background:
                radial-gradient(65% 70% at 85% 0%, rgba(255,255,255,{{ $theme['isDark'] ? '0.08' : '0.45' }}) 0%, transparent 60%),
                radial-gradient(90% 90% at 0% 0%, color-mix(in srgb, {{ $btn }} 45%, transparent) 0%, transparent 65%),
                linear-gradient(to bottom, color-mix(in srgb, {{ $btn }} 22%, {{ $bg }}) 0%, {{ $bg }} 100%);"></div>
        @endif

        <div class="absolute top-4 inset-x-4 flex items-center justify-between">
            @if ($openNow !== null)
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-bold text-white backdrop-blur-md"
                      style="background-color: {{ $openNow ? 'rgba(22,163,74,0.85)' : 'rgba(30,30,30,0.55)' }};">
                    <span class="h-1.5 w-1.5 rounded-full {{ $openNow ? 'bg-white animate-pulse' : 'bg-red-400' }}"></span>
                    {{ $openNow ? 'Aberto agora' : 'Fechado agora' }}
                </span>
            @else
                <span></span>
            @endif
        </div>
    </div>

    {{-- Computador: jeito de perfil de rede social -- cabeçalho da marca de ponta a ponta,
         coluna lateral (história, contato, atalhos) e o conteúdo da loja no meio (Léo,
         produtos, trabalhos, serviços, avaliações). No celular a ordem do HTML é a de sempre. --}}
    <div class="lg:grid lg:grid-cols-[300px_minmax(0,1fr)] lg:items-start lg:gap-x-8 lg:px-2 xl:grid-cols-[340px_minmax(0,1fr)] xl:gap-x-10">

    {{-- Cabeçalho da marca --}}
    <div class="relative -mt-14 px-6 lg:col-span-2 lg:row-start-1 lg:-mt-20 lg:px-8 lg:pb-6 lg:mb-8">
        {{-- Computador: ações principais à direita do perfil --}}
        <div class="absolute bottom-10 right-8 hidden items-center gap-2 lg:flex">
            @if ($whatsapp)
                <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 rounded-full bg-[#25D366] px-5 py-3 text-[14px] font-bold text-white shadow-lg shadow-black/10 transition hover:brightness-105">
                    @include('livewire.portal._lux-icon', ['i' => 'whatsapp', 'c' => 'h-4 w-4'])
                    Chamar no WhatsApp
                </a>
            @endif
            <button type="button" @click="share()" class="inline-flex items-center gap-2 rounded-full px-5 py-3 text-[14px] font-bold transition hover:brightness-105" style="{{ $glass }}">
                @include('livewire.portal._lux-icon', ['i' => 'share', 'c' => 'h-4 w-4'])
                <span x-text="copied ? 'Link copiado!' : 'Compartilhar'">Compartilhar</span>
            </button>
        </div>
        <div class="flex items-end gap-3.5">
            <a href="{{ route('admin.dashboard') }}" title="Painel do lojista" class="ardesk-fade-up shrink-0">
                @if ($tenant->logoUrl())
                    <img src="{{ $tenant->logoUrl() }}" alt="{{ $tenant->name }}" class="h-[5.25rem] w-[5.25rem] lg:h-32 lg:w-32 rounded-full object-cover bg-white"
                         style="box-shadow: 0 0 0 4px {{ $bg }}, 0 0 0 5px color-mix(in srgb, {{ $btn }} 45%, transparent), 0 20px 40px -14px rgba(0,0,0,0.45);">
                @else
                    <div class="h-[5.25rem] w-[5.25rem] lg:h-32 lg:w-32 rounded-full flex items-center justify-center text-3xl lg:text-5xl font-black"
                         style="{{ $display }} background-color: {{ $btn }}; color: {{ $theme['text'] }}; box-shadow: 0 0 0 4px {{ $bg }}, 0 20px 40px -14px rgba(0,0,0,0.45);">
                        {{ mb_substr($tenant->name, 0, 1) }}
                    </div>
                @endif
            </a>
            @if ($tenant->hub_tagline)
                <p class="ardesk-fade-up pb-2.5 text-[10.5px] font-extrabold uppercase tracking-[0.08em] leading-[1.4] line-clamp-2" style="color: {{ $btn }}; animation-delay: 60ms;">
                    {{ $tenant->hub_tagline }}
                </p>
            @endif
        </div>

        <h1 class="ardesk-fade-up mt-4 text-[32px] sm:text-[36px] lg:text-[42px] xl:text-[48px] lg:mt-5 lg:max-w-[50%] xl:max-w-[58%] leading-[1.08] font-extrabold tracking-tight text-balance" style="{{ $display }} animation-delay: 90ms;">
            {{ $displayName }}
        </h1>
        @if ($instagramIsPrimary && ! $tenant->hidesStoreNameForInstagram())
            <p class="ardesk-fade-up mt-1 text-sm font-medium opacity-60" style="animation-delay: 110ms;">{{ $tenant->name }}</p>
        @endif

        <div class="ardesk-fade-up mt-3 flex items-center gap-2.5" style="animation-delay: 120ms;" aria-hidden="true">
            <span class="h-[2px] w-8 rounded-full opacity-30" style="background-color: {{ $fg }};"></span>
            <span class="h-1 w-1 rotate-45" style="background-color: {{ $btn }};"></span>
            <span class="h-[2px] w-8 rounded-full opacity-30" style="background-color: {{ $fg }};"></span>
        </div>

        @if ($tenant->hub_specialties)
            <p class="ardesk-fade-up mt-3 text-[14.5px] lg:text-[17px] lg:max-w-[50%] xl:max-w-[58%] font-medium opacity-75" style="animation-delay: 140ms;">{{ $tenant->hub_specialties }}</p>
        @endif

        {{-- Contatos: pílulas finas, todas no mesmo estilo --}}
        <div class="ardesk-fade-up mt-4 flex flex-wrap items-center gap-2 lg:max-w-[50%] xl:max-w-[58%]" style="animation-delay: 160ms;">
            @if ($whatsapp)
                <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 rounded-full pl-1.5 pr-3.5 py-1.5 text-[12.5px] font-bold transition hover:brightness-105 active:scale-95 lg:hidden" style="{{ $glass }}">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full text-white" style="background-color: #25D366;">
                        @include('livewire.portal._lux-icon', ['i' => 'whatsapp', 'c' => 'h-3.5 w-3.5'])
                    </span>
                    WhatsApp
                </a>
            @endif
            @if ($tenant->websiteHost())
                <a href="{{ $tenant->website_url }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 rounded-full pl-1.5 pr-3.5 py-1.5 text-[12.5px] font-bold transition hover:brightness-105 active:scale-95" style="{{ $glass }}">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full text-white" style="background-color: {{ $btn }};">
                        @include('livewire.portal._lux-icon', ['i' => 'globe', 'c' => 'h-3.5 w-3.5'])
                    </span>
                    {{ $tenant->websiteHost() }}
                </a>
            @endif
            @if ($tenant->hub_city || $mapsUrl)
                <a @if ($mapsUrl) href="{{ $mapsUrl }}" target="_blank" rel="noopener" @endif
                   class="inline-flex items-center gap-2 rounded-full pl-1.5 pr-3.5 py-1.5 text-[12.5px] font-bold transition {{ $mapsUrl ? 'hover:brightness-105 active:scale-95' : '' }}" style="{{ $glass }}">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full" style="background-color: color-mix(in srgb, {{ $btn }} 14%, transparent); color: {{ $btn }};">
                        @include('livewire.portal._lux-icon', ['i' => 'pin', 'c' => 'h-3.5 w-3.5'])
                    </span>
                    {{ $tenant->hub_city ?: 'Como chegar' }}
                </a>
            @endif
            @if (! $instagramIsPrimary && $tenant->instagram_handle)
                <a href="https://instagram.com/{{ $tenant->instagram_handle }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 rounded-full pl-1.5 pr-3.5 py-1.5 text-[12.5px] font-bold transition hover:brightness-105 active:scale-95" style="{{ $glass }}">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full" style="background-color: color-mix(in srgb, {{ $btn }} 14%, transparent); color: {{ $btn }};">
                        @include('livewire.portal._lux-icon', ['i' => 'instagram', 'c' => 'h-3.5 w-3.5'])
                    </span>
                    Instagram
                </a>
            @endif
        </div>
    </div>

    <div class="lg:col-start-2 lg:row-start-2 lg:min-w-0">
    {{-- Léo (o avatar dele fica dentro da barra -- sem rótulo repetido em cima) --}}
    <div class="hidden lg:block mb-4">
        <p class="text-[11.5px] font-extrabold uppercase tracking-[0.14em]" style="color: {{ $btn }};">Atendimento</p>
        <p class="mt-1 text-[26px] font-extrabold leading-tight" style="{{ $display }}">Como podemos te ajudar?</p>
        <p class="mt-1 text-[14.5px] font-medium opacity-65">Pergunte ao Léo, nosso assistente: ele responde na hora, a qualquer momento.</p>
    </div>
    <div class="px-5 mt-7 lg:mt-0 lg:px-0">
        {{-- O Léo é um componente só: no computador o hub.blade.php move ele pra landing (_hub-desktop). --}}
        <div data-hub-slot-mobile="leo"><div data-hub-move="leo"><livewire:portal.hub-chat /></div></div>
    </div>

    {{-- Botões: redondos, 3 por vez; o resto arrastando pro lado --}}
    <nav class="mt-9 lg:hidden" aria-label="Atalhos"
         x-data="{ page: 0 }">
        <div class="flex overflow-x-auto snap-x snap-mandatory lg:grid lg:grid-cols-2 lg:gap-3 lg:overflow-visible" style="scrollbar-width: none; --hub-card: color-mix(in srgb, {{ $fg }} 7%, transparent); --hub-ring: color-mix(in srgb, {{ $fg }} 14%, transparent);"
             x-ref="track" @scroll.debounce.60ms="const max = $el.scrollWidth - $el.clientWidth; page = max > 0 ? Math.round($el.scrollLeft / max * {{ max($pages - 1, 0) }}) : 0">
            @foreach ($shortcuts as $shortcut)
                <a href="{{ $shortcut['url'] }}" @if ($shortcut['external']) target="_blank" rel="noopener" @endif
                   class="ardesk-fade-up group w-1/3 shrink-0 snap-start flex flex-col items-center gap-2 px-1 text-center lg:w-auto lg:flex-row lg:gap-3 lg:rounded-2xl lg:p-3 lg:text-left lg:transition lg:hover:-translate-y-0.5 lg:[background-color:var(--hub-card)] lg:[box-shadow:inset_0_0_0_1px_var(--hub-ring)]" style="animation-delay: {{ 220 + $loop->index * 50 }}ms;">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full transition duration-300 group-hover:-translate-y-0.5 group-active:scale-95 [&_svg]:h-[22px] [&_svg]:w-[22px]"
                          style="{{ $glass }} color: {{ $btn }};">
                        @if ($shortcut['lux'])
                            @include('livewire.portal._lux-icon', ['i' => $shortcut['lux']])
                        @else
                            @include('livewire.portal._hub-icon', ['hubIcon' => $shortcut['hub']])
                        @endif
                    </span>
                    <span class="text-[11.5px] lg:text-[14px] font-bold leading-tight opacity-80 line-clamp-2 group-hover:opacity-100">{{ $shortcut['label'] }}</span>
                </a>
            @endforeach
            <button type="button" @click="share()" class="group w-1/3 shrink-0 snap-start flex flex-col items-center gap-2 px-1 text-center lg:w-auto lg:flex-row lg:gap-3 lg:rounded-2xl lg:p-3 lg:text-left lg:transition lg:hover:-translate-y-0.5 lg:[background-color:var(--hub-card)] lg:[box-shadow:inset_0_0_0_1px_var(--hub-ring)]">
                <span class="flex h-14 w-14 items-center justify-center rounded-full transition duration-300 group-hover:-translate-y-0.5 group-active:scale-95" style="{{ $glass }} color: {{ $btn }};">
                    <span x-show="!copied">@include('livewire.portal._lux-icon', ['i' => 'share', 'c' => 'h-[22px] w-[22px]'])</span>
                    <span x-show="copied" x-cloak>@include('livewire.portal._lux-icon', ['i' => 'check', 'c' => 'h-[22px] w-[22px]'])</span>
                </span>
                <span class="text-[11.5px] lg:text-[14px] font-bold leading-tight opacity-80" x-text="copied ? 'Link copiado!' : 'Compartilhar'">Compartilhar</span>
            </button>
        </div>
        @if ($pages > 1)
            <div class="mt-3 flex justify-center gap-1.5 lg:hidden" aria-hidden="true">
                @for ($p = 0; $p < $pages; $p++)
                    <button type="button" tabindex="-1" @click="$refs.track.scrollTo({ left: Math.min({{ $p }} * $refs.track.clientWidth, $refs.track.scrollWidth - $refs.track.clientWidth), behavior: 'smooth' })"
                            class="h-1.5 rounded-full transition-all duration-300"
                            :class="page === {{ $p }} ? 'w-5' : 'w-1.5 opacity-30'"
                            style="background-color: {{ $btn }};"></button>
                @endfor
            </div>
        @endif
    </nav>

    {{-- Avalie e ganhe + o que os clientes dizem --}}
    <div data-hub-slot-mobile="reviews"><div data-hub-move="reviews"><livewire:portal.reviews :pad="'px-7 lg:px-0'" /></div></div>
    </div>

    <aside class="lg:col-start-1 lg:row-start-2 lg:sticky lg:top-6 lg:space-y-4">
        {{-- Nossa história --}}
        @if ($tenant->hub_about)
            {{-- Texto inteiro, com as quebras de linha que o lojista escreveu (é curto: até 700 caracteres). --}}
            <section class="px-7 mt-12 lg:mt-0 lg:rounded-[24px] lg:p-6 lg:[background-color:var(--hub-card-bg)] lg:[box-shadow:inset_0_0_0_1px_var(--hub-card-ring)]"
                     style="--hub-card-bg: color-mix(in srgb, {{ $fg }} 5%, transparent); --hub-card-ring: color-mix(in srgb, {{ $fg }} 10%, transparent);">
                <p class="text-[10.5px] lg:text-[11.5px] font-extrabold uppercase tracking-[0.14em]" style="color: {{ $btn }};">Nossa história</p>
                <p class="mt-3 whitespace-pre-line text-[16px] lg:text-[15px] leading-[1.65] font-medium opacity-85">{{ trim($tenant->hub_about) }}</p>
            </section>
        @endif

        {{-- Computador: atalhos da loja numa lista --}}
        <nav class="hidden lg:block rounded-[24px] p-3" style="{{ $card }}" aria-label="Atalhos">
            <p class="px-3 pb-2 pt-2 text-[11.5px] font-extrabold uppercase tracking-[0.14em]" style="color: {{ $btn }};">Atalhos</p>
            @foreach ($shortcuts as $shortcut)
                <a href="{{ $shortcut['url'] }}" @if ($shortcut['external']) target="_blank" rel="noopener" @endif
                   class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 transition hover:[background-color:color-mix(in_srgb,currentColor_7%,transparent)]">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full [&_svg]:h-5 [&_svg]:w-5" style="{{ $glass }} color: {{ $btn }};">
                        @if ($shortcut['lux'])
                            @include('livewire.portal._lux-icon', ['i' => $shortcut['lux']])
                        @else
                            @include('livewire.portal._hub-icon', ['hubIcon' => $shortcut['hub']])
                        @endif
                    </span>
                    <span class="min-w-0 flex-1 truncate text-[14.5px] font-bold opacity-85 group-hover:opacity-100">{{ $shortcut['label'] }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 opacity-30 transition group-hover:translate-x-0.5 group-hover:opacity-70"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                </a>
            @endforeach
        </nav>

        {{-- Computador: onde fica / horário --}}
        @if ($mapsUrl || $tenant->hub_city || $openNow !== null)
            <section class="hidden lg:block rounded-[24px] p-6" style="{{ $card }}">
                <p class="text-[11.5px] font-extrabold uppercase tracking-[0.14em]" style="color: {{ $btn }};">Informações</p>
                <ul class="mt-3 space-y-3 text-[14px] font-semibold">
                    @if ($openNow !== null)
                        <li class="flex items-center gap-2.5">
                            <span class="h-2.5 w-2.5 rounded-full {{ $openNow ? 'bg-emerald-500' : 'bg-red-400' }}"></span>
                            <span class="opacity-85">{{ $openNow ? 'Aberto agora' : 'Fechado agora' }}</span>
                        </li>
                    @endif
                    @if ($tenant->hub_city || $mapsUrl)
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 opacity-60">@include('livewire.portal._lux-icon', ['i' => 'pin', 'c' => 'h-4 w-4'])</span>
                            <span class="opacity-85">
                                {{ $tenant->hub_city ?: 'Nosso endereço' }}
                                @if ($mapsUrl)
                                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="mt-0.5 block text-[13px] font-bold" style="color: {{ $btn }};">Ver no mapa</a>
                                @endif
                            </span>
                        </li>
                    @endif
                </ul>
            </section>
        @endif
    </aside>

    </div>{{-- /grade --}}

    @if ($tenant->plan_tier !== 'premium')
        @include('livewire.portal._made-with', ['fg' => $fg ?? $theme['foreground'], 'class' => 'mt-12 lg:mt-16'])
    @endif
</div>
