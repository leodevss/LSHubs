<div>
@if ($tenant->hub_assistant_enabled)
    {{-- Celular: _hub-luxe (como sempre). Computador: _hub-desktop, uma landing page da loja.
         O Léo e as avaliações existem uma vez só: este script move cada um pro lugar
         certo conforme a largura da tela (e de novo se ela mudar). --}}
    <div x-data="{
            move() {
                const desktop = window.matchMedia('(min-width: 1024px)').matches;
                document.querySelectorAll('[data-hub-move]').forEach((el) => {
                    const key = el.dataset.hubMove;
                    const target = document.querySelector(desktop ? `[data-hub-slot-desktop='${key}']` : `[data-hub-slot-mobile='${key}']`)
                        || document.querySelector(`[data-hub-slot-mobile='${key}']`);
                    if (target && el.parentElement !== target) target.appendChild(el);
                });
            },
            init() {
                this.move();
                window.matchMedia('(min-width: 1024px)').addEventListener('change', () => this.move());
                window.Livewire?.hook?.('commit', ({ succeed }) => succeed(() => queueMicrotask(() => this.move())));
            },
         }">
        <div class="lg:hidden">@include('livewire.portal._hub-luxe')</div>
        <div class="hidden lg:block">@include('livewire.portal._hub-desktop')</div>
    </div>
@else
{{-- Hub clássico: continua uma coluna estreita (a página agora é larga por causa do Hub com o Léo). --}}
<div class="mx-auto max-w-md space-y-8">
    <div class="text-center">
        <a href="{{ route('admin.dashboard') }}" title="Painel do lojista" class="ardesk-fade-up relative inline-block">
            <span class="ardesk-ring pointer-events-none absolute inset-0 rounded-full" style="box-shadow: 0 0 0 2px {{ $theme['button'] }};"></span>
            @if ($tenant->logoUrl())
                <img src="{{ $tenant->logoUrl() }}" alt="{{ $tenant->name }}"
                     class="relative mx-auto h-20 w-20 rounded-full object-cover ring-1 ring-white/10 shadow-lg shadow-black/40">
            @else
                <div class="relative mx-auto h-20 w-20 rounded-full bg-gradient-to-br from-neutral-700 to-neutral-900 ring-1 ring-white/10 shadow-lg shadow-black/40 flex items-center justify-center text-2xl font-semibold text-neutral-200">
                    {{ mb_substr($tenant->name, 0, 1) }}
                </div>
            @endif
        </a>
        @php
            $instagramIsPrimary = $tenant->usesInstagramAsPrimaryName();
        @endphp
        <h1 class="ardesk-fade-up mt-4 text-xl font-semibold tracking-tight" style="animation-delay: 80ms;">
            {{ $instagramIsPrimary ? '@'.$tenant->instagram_handle : $tenant->name }}
        </h1>
        @if ($instagramIsPrimary && ! $tenant->hidesStoreNameForInstagram())
            <p class="ardesk-fade-up mt-0.5 text-sm opacity-50" style="animation-delay: 110ms;">{{ $tenant->name }}</p>
        @elseif (! $instagramIsPrimary && $tenant->instagram_handle)
            <p class="ardesk-fade-up mt-0.5 text-sm opacity-50" style="animation-delay: 110ms;">{{ '@'.$tenant->instagram_handle }}</p>
        @endif
        <p class="ardesk-fade-up mt-1 text-sm opacity-60" style="animation-delay: 140ms;">{{ $tenant->hubTagline() }}</p>

        @if ($openNow !== null)
            {{-- Cor sólida e opaca de propósito -- um tom translúcido de
                 verde/vermelho só tem contraste em cima de um fundo escuro
                 (o padrão), mas o lojista pode escolher qualquer cor de
                 fundo pro Hub (inclusive rosa, claro, etc.), e aí o selo
                 quase sumia. Sólido garante leitura em cima de qualquer
                 fundo, sem depender do tema. --}}
            <div class="ardesk-fade-up mt-3 inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium text-white"
                 style="animation-delay: 160ms; background-color: {{ $openNow ? '#16a34a' : '#dc2626' }};">
                <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                {{ $openNow ? 'Aberto agora' : 'Fechado agora' }}
            </div>
        @endif
    </div>

    <div class="space-y-3">
        @foreach ($links as $link)
            @php $delay = 200 + $loop->index * 70; @endphp
            @switch($link->type)
                @case('address')
                    {{-- Closed by default -- the embedded map is the tallest
                         thing in this list by far, and most visitors are
                         here to tap a button, not browse a map inline. The
                         iframe itself only mounts once opened (x-if, not
                         just x-show), so it never loads for someone who
                         never taps this card either. --}}
                    <div class="ardesk-fade-up ardesk-card rounded-2xl p-4 backdrop-blur" x-data="{ open: false }"
                         style="animation-delay: {{ $delay }}ms; --ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                        <button type="button" @click="open = !open" class="group w-full flex items-center gap-3 text-left">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3"
                                  style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                                @include('livewire.portal._hub-icon', ['hubIcon' => $link->icon ?? 'map-pin'])
                            </span>
                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-medium">{{ $link->label ?: 'Endereço' }}</div>
                                <div class="text-xs opacity-60">{{ $link->description ?: 'Visite nossa loja' }}</div>
                            </div>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                 class="h-4 w-4 opacity-50 transition-transform duration-200 shrink-0" :class="{ 'rotate-180': open }">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="pt-3">
                            <template x-if="open">
                                <iframe src="{{ $tenant->mapsEmbedUrl() }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                                        class="w-full h-48 rounded-xl border-0" style="filter: grayscale(0.15) contrast(1.05);"></iframe>
                            </template>

                            <div class="flex gap-4 mt-3 text-xs">
                                <a href="{{ $tenant->mapsUrl() }}" target="_blank" rel="noopener" class="opacity-60 hover:opacity-100 transition">
                                    Abrir no Google Maps
                                </a>
                                <a href="{{ $tenant->wazeUrl() }}" target="_blank" rel="noopener" class="opacity-60 hover:opacity-100 transition">
                                    Abrir no Waze
                                </a>
                            </div>
                        </div>
                    </div>
                @break

                @case('quick_quote')
                    <div class="ardesk-fade-up ardesk-card rounded-2xl overflow-hidden backdrop-blur"
                         style="animation-delay: {{ $delay }}ms; --ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-hover-bg: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                        <button type="button" wire:click="toggleQuoteForm"
                                class="group w-full flex items-center gap-3 p-4 text-left transition">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3 group-active:scale-95"
                                  style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                                @include('livewire.portal._hub-icon', ['hubIcon' => $link->icon ?? 'chat'])
                            </span>
                            <div class="flex-1">
                                <div class="text-sm font-medium">{{ $link->label ?: 'Orçamento Rápido' }}</div>
                                <div class="text-xs opacity-60">{{ $link->description ?: 'Fale com a gente no WhatsApp' }}</div>
                            </div>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                                 class="h-4 w-4 opacity-50 transition-transform" :class="{ 'rotate-180': $wire.showQuoteForm }">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div x-data x-show="$wire.showQuoteForm" x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="px-4 pb-4 space-y-3 pt-4"
                             style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 1px 0 0 color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent);">
                            <div>
                                <input type="text" placeholder="Seu nome" wire:model="quoteName"
                                       class="w-full rounded-xl focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                                       style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
                                @error('quoteName') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <input type="text" placeholder="Sua cidade (opcional)" wire:model="quoteCity"
                                       class="w-full rounded-xl focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                                       style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
                                @error('quoteCity') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <textarea placeholder="O que você precisa?" wire:model="quoteMessage" rows="3"
                                          class="w-full rounded-xl focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition resize-none"
                                          style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);"></textarea>
                                @error('quoteMessage') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                            </div>
                            <button type="button" wire:click="sendQuote"
                                    style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                                    class="ardesk-shine w-full flex items-center justify-center gap-2 rounded-xl text-sm font-semibold py-2.5 transition hover:brightness-110 active:scale-[0.98]">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" fill="currentColor" class="h-4 w-4">
                                    <path d="M16.001 3.2c-7.064 0-12.8 5.736-12.8 12.8 0 2.259.593 4.472 1.718 6.418L3.2 28.8l6.563-1.719a12.741 12.741 0 0 0 6.238 1.619h.005c7.064 0 12.8-5.736 12.8-12.8S23.07 3.2 16.001 3.2zm7.504 18.204c-.319.898-1.582 1.646-2.582 1.859-.688.145-1.586.26-4.611-.988-3.871-1.601-6.364-5.539-6.559-5.797-.187-.258-1.57-2.089-1.57-3.985s.984-2.828 1.334-3.215c.293-.321.775-.469 1.239-.469.15 0 .285.008.406.014.356.015.535.036.769.598.293.703.996 2.434 1.082 2.612.088.178.146.386.03.626-.111.242-.166.391-.328.601-.163.211-.343.469-.489.63-.163.181-.333.377-.143.699.19.322.845 1.394 1.815 2.257 1.246 1.112 2.288 1.462 2.629 1.622.336.157.535.132.732-.081.198-.213.856-.998 1.086-1.34.23-.343.459-.283.769-.169.312.114 1.973.93 2.312 1.099.34.169.567.253.649.396.083.145.083.834-.236 1.732z" />
                                </svg>
                                Enviar pelo WhatsApp
                            </button>
                        </div>
                    </div>
                @break

                @case('client_area')
                    <a href="{{ $clientAreaUrl }}"
                       style="animation-delay: {{ $delay }}ms; --ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-hover-bg: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);"
                       class="ardesk-fade-up ardesk-card ardesk-shine group flex items-center gap-3 rounded-2xl p-4 backdrop-blur transition active:scale-[0.98]">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3 group-active:scale-95"
                              style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                            @include('livewire.portal._hub-icon', ['hubIcon' => $link->icon ?? 'user'])
                        </span>
                        <div class="flex-1">
                            <div class="text-sm font-semibold">{{ $link->label ?: 'Área do Cliente' }}</div>
                            <div class="text-xs opacity-70">{{ $link->description ?: $clientAreaDescription }}</div>
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                             class="h-4 w-4 opacity-60 transition group-hover:translate-x-1">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>
                @break

                @case('scheduling')
                    <a href="{{ $schedulingUrl }}"
                       style="animation-delay: {{ $delay }}ms; --ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-hover-bg: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);"
                       class="ardesk-fade-up ardesk-card ardesk-shine group flex items-center gap-3 rounded-2xl p-4 backdrop-blur transition active:scale-[0.98]">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3 group-active:scale-95"
                              style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                            @include('livewire.portal._hub-icon', ['hubIcon' => $link->icon ?? 'calendar'])
                        </span>
                        <div class="flex-1">
                            <div class="text-sm font-semibold">{{ $link->label ?: 'Nossos serviços' }}</div>
                            <div class="text-xs opacity-70">{{ $link->description ?: 'Veja tudo e agende em menos de 1 minuto' }}</div>
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                             class="h-4 w-4 opacity-60 transition group-hover:translate-x-1">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>
                @break

                @case('catalog')
                    <a href="{{ $catalogUrl }}"
                       style="animation-delay: {{ $delay }}ms; --ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-hover-bg: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);"
                       class="ardesk-fade-up ardesk-card ardesk-shine group flex items-center gap-3 rounded-2xl p-4 backdrop-blur transition active:scale-[0.98]">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3 group-active:scale-95"
                              style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                            @include('livewire.portal._hub-icon', ['hubIcon' => $link->icon ?? 'shop'])
                        </span>
                        <div class="flex-1">
                            <div class="text-sm font-semibold">{{ $link->label ?: 'Catálogo' }}</div>
                            <div class="text-xs opacity-70">{{ $link->description ?: 'Veja nossos produtos e peça em poucos cliques' }}</div>
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                             class="h-4 w-4 opacity-60 transition group-hover:translate-x-1">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>
                @break

                @case('portfolio')
                    <a href="{{ $portfolioUrl }}"
                       style="animation-delay: {{ $delay }}ms; --ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-hover-bg: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);"
                       class="ardesk-fade-up ardesk-card ardesk-shine group flex items-center gap-3 rounded-2xl p-4 backdrop-blur transition active:scale-[0.98]">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3 group-active:scale-95"
                              style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                            @include('livewire.portal._hub-icon', ['hubIcon' => $link->icon ?? 'camera'])
                        </span>
                        <div class="flex-1">
                            <div class="text-sm font-semibold">{{ $link->label ?: 'Portfólio' }}</div>
                            <div class="text-xs opacity-70">{{ $link->description ?: 'Veja alguns dos nossos trabalhos' }}</div>
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                             class="h-4 w-4 opacity-60 transition group-hover:translate-x-1">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>
                @break

                @case('custom')
                    <a href="{{ $link->url }}" target="_blank" rel="noopener"
                       style="animation-delay: {{ $delay }}ms; --ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-hover-bg: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);"
                       class="ardesk-fade-up ardesk-card ardesk-shine group flex items-center gap-3 rounded-2xl p-4 backdrop-blur transition active:scale-[0.98]">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3 group-active:scale-95"
                              style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                            @include('livewire.portal._hub-icon', ['hubIcon' => $link->icon])
                        </span>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-semibold">{{ $link->label }}</div>
                            @if ($link->description)
                                <div class="text-xs opacity-70">{{ $link->description }}</div>
                            @endif
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                             class="h-4 w-4 opacity-60 transition group-hover:translate-x-1 shrink-0">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>
                @break
            @endswitch
        @endforeach

        @if ($links->isEmpty())
            <p class="text-center text-sm opacity-50 py-8">Nenhum módulo ativado ainda.</p>
        @endif
    </div>

    <livewire:portal.reviews pad="" />

    <div class="ardesk-fade-up text-center" style="animation-delay: {{ 200 + $links->count() * 70 }}ms;"
         x-data="{
            copied: false,
            share() {
                if (navigator.share) {
                    navigator.share({ title: document.title, url: window.location.href }).catch(() => {});
                    return;
                }
                navigator.clipboard.writeText(window.location.href);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            },
         }">
        <button type="button" @click="share()"
                class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium transition hover:brightness-110"
                style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); color: {{ $theme['foreground'] }};">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186 9.566-5.314m-9.566 7.5 9.566 5.314m0 0a2.25 2.25 0 1 0 3.935 2.186 2.25 2.25 0 0 0-3.935-2.186Zm0-12.814a2.25 2.25 0 1 0 3.933-2.185 2.25 2.25 0 0 0-3.933 2.185Z" />
            </svg>
            <span x-text="copied ? 'Link copiado!' : 'Compartilhar'"></span>
        </button>
    </div>

    @if ($tenant->plan_tier !== 'premium')
        @include('livewire.portal._made-with', ['fg' => $theme['foreground'] ?? '#ffffff', 'class' => 'ardesk-fade-up'])
    @endif

</div>
@endif
</div>
