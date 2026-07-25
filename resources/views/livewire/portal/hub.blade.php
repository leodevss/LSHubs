<div class="space-y-8">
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
        <h1 class="ardesk-fade-up mt-4 text-xl font-semibold tracking-tight" style="animation-delay: 80ms;">{{ $tenant->name }}</h1>
        <p class="ardesk-fade-up mt-1 text-sm opacity-60" style="animation-delay: 140ms;">Como podemos te ajudar hoje?</p>
    </div>

    <div class="space-y-3">
        @foreach ($links as $link)
            @php $delay = 200 + $loop->index * 70; @endphp
            @switch($link->type)
                @case('address')
                    <div class="ardesk-fade-up ardesk-card rounded-2xl p-4 backdrop-blur"
                         style="animation-delay: {{ $delay }}ms; --ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full"
                                  style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 10.5-7.5 10.5s-7.5-3.358-7.5-10.5a7.5 7.5 0 1 1 15 0Z" />
                                </svg>
                            </span>
                            <div>
                                <div class="text-sm font-medium">{{ $link->label ?: 'Endereço' }}</div>
                                <div class="text-xs opacity-60">{{ $link->description ?: 'Visite nossa loja' }}</div>
                            </div>
                        </div>

                        <iframe src="{{ $tenant->mapsEmbedUrl() }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                                class="w-full h-48 rounded-xl border-0" style="filter: grayscale(0.15) contrast(1.05);"></iframe>

                        <div class="flex gap-4 mt-3 text-xs">
                            <a href="{{ $tenant->mapsUrl() }}" target="_blank" rel="noopener" class="opacity-60 hover:opacity-100 transition">
                                Abrir no Google Maps
                            </a>
                            <a href="{{ $tenant->wazeUrl() }}" target="_blank" rel="noopener" class="opacity-60 hover:opacity-100 transition">
                                Abrir no Waze
                            </a>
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
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 12h.008v.008H8.25V12Zm3.75 0h.008v.008H12V12Zm3.75 0h.008v.008h-.008V12Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                                </svg>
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
                             style="box-shadow: inset 0 1px 0 0 color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent);">
                            <div>
                                <input type="text" placeholder="Seu nome" wire:model="quoteName"
                                       class="w-full rounded-xl bg-black/20 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                                       style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
                                @error('quoteName') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <input type="text" placeholder="Seu telefone" wire:model="quotePhone"
                                       class="w-full rounded-xl bg-black/20 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                                       style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
                                @error('quotePhone') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <textarea placeholder="O que você precisa?" wire:model="quoteMessage" rows="3"
                                          class="w-full rounded-xl bg-black/20 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition resize-none"
                                          style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);"></textarea>
                                @error('quoteMessage') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                            </div>
                            <button type="button" wire:click="sendQuote"
                                    style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                                    class="ardesk-shine w-full flex items-center justify-center gap-2 rounded-xl text-sm font-semibold py-2.5 transition hover:brightness-110 active:scale-[0.98]">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4">
                                    <path d="M3.75 3.5a.75.75 0 0 1 1.014-.7l16.5 6.5a.75.75 0 0 1 0 1.4l-16.5 6.5a.75.75 0 0 1-1.014-.7v-4.882l9.582-1.618-9.582-1.618V3.5Z" />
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
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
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
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0V11.25a2.25 2.25 0 0 1 2.25-2.25h13.5a2.25 2.25 0 0 1 2.25 2.25v7.5" />
                            </svg>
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
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.75V21h16.5V9.75M3.75 9.75 5.25 3h13.5l1.5 6.75m-16.5 0h16.5m-16.5 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0" />
                            </svg>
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

                @case('custom')
                    {{-- The modal (position: fixed) must NOT be a descendant of the
                         ardesk-fade-up wrapper: that class's entrance animation sets
                         a transform, and per spec any transform on an ancestor --
                         even a resting translateY(0) left behind by fill-mode --
                         turns it into the containing block for fixed-position
                         children, confining the modal to this small list row
                         instead of the viewport. Keep x-data on this outer,
                         transform-free div and the modal as its sibling. --}}
                    <div @if($link->description) x-data="{ showModal: false }" @endif>
                        <div class="ardesk-fade-up" style="animation-delay: {{ $delay }}ms;">
                        @if ($link->description)
                            <button type="button" @click="showModal = true"
                                    style="--ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-hover-bg: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);"
                                    class="ardesk-card ardesk-shine group w-full flex items-center gap-3 rounded-2xl p-4 backdrop-blur transition active:scale-[0.98]">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3 group-active:scale-95"
                                      style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                                    @switch($link->icon)
                                        @case('instagram')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                                <rect x="3.75" y="3.75" width="16.5" height="16.5" rx="4.5" />
                                                <path d="M15.75 8.25a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                                                <circle cx="16.5" cy="7.5" r=".375" fill="currentColor" stroke="none" />
                                            </svg>
                                            @break
                                        @case('phone')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h1.5a2.25 2.25 0 0 0 2.25-2.25v-1.372a1.125 1.125 0 0 0-.852-1.09l-4.423-1.106a1.125 1.125 0 0 0-1.173.417l-.97 1.293a1.125 1.125 0 0 1-1.21.38 12.035 12.035 0 0 1-7.143-7.143 1.125 1.125 0 0 1 .38-1.21l1.293-.97a1.125 1.125 0 0 0 .417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.09-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                                            </svg>
                                            @break
                                        @case('email')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.007 1.874l-7.5 5.001a2.25 2.25 0 0 1-2.486 0l-7.5-5.001A2.25 2.25 0 0 1 2.25 6.993V6.75" />
                                            </svg>
                                            @break
                                        @case('whatsapp')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5">
                                                <path d="M3.75 3.5a.75.75 0 0 1 1.014-.7l16.5 6.5a.75.75 0 0 1 0 1.4l-16.5 6.5a.75.75 0 0 1-1.014-.7v-4.882l9.582-1.618-9.582-1.618V3.5Z" />
                                            </svg>
                                            @break
                                        @default
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                                            </svg>
                                    @endswitch
                                </span>
                                <div class="flex-1 text-left">
                                    <div class="text-sm font-semibold">{{ $link->label }}</div>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                     class="h-4 w-4 opacity-60 transition group-hover:translate-x-1">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            </button>
                        @else
                            <a href="{{ $link->url }}" target="_blank" rel="noopener"
                               style="--ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-hover-bg: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);"
                               class="ardesk-card ardesk-shine group flex items-center gap-3 rounded-2xl p-4 backdrop-blur transition active:scale-[0.98]">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3 group-active:scale-95"
                                      style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                                    @switch($link->icon)
                                        @case('instagram')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                                <rect x="3.75" y="3.75" width="16.5" height="16.5" rx="4.5" />
                                                <path d="M15.75 8.25a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                                                <circle cx="16.5" cy="7.5" r=".375" fill="currentColor" stroke="none" />
                                            </svg>
                                            @break
                                        @case('phone')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h1.5a2.25 2.25 0 0 0 2.25-2.25v-1.372a1.125 1.125 0 0 0-.852-1.09l-4.423-1.106a1.125 1.125 0 0 0-1.173.417l-.97 1.293a1.125 1.125 0 0 1-1.21.38 12.035 12.035 0 0 1-7.143-7.143 1.125 1.125 0 0 1 .38-1.21l1.293-.97a1.125 1.125 0 0 0 .417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.09-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                                            </svg>
                                            @break
                                        @case('email')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.007 1.874l-7.5 5.001a2.25 2.25 0 0 1-2.486 0l-7.5-5.001A2.25 2.25 0 0 1 2.25 6.993V6.75" />
                                            </svg>
                                            @break
                                        @case('whatsapp')
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5">
                                                <path d="M3.75 3.5a.75.75 0 0 1 1.014-.7l16.5 6.5a.75.75 0 0 1 0 1.4l-16.5 6.5a.75.75 0 0 1-1.014-.7v-4.882l9.582-1.618-9.582-1.618V3.5Z" />
                                            </svg>
                                            @break
                                        @default
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                                            </svg>
                                    @endswitch
                                </span>
                                <div class="flex-1">
                                    <div class="text-sm font-semibold">{{ $link->label }}</div>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                     class="h-4 w-4 opacity-60 transition group-hover:translate-x-1">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            </a>
                        @endif
                        </div>

                        @if ($link->description)
                            <div x-show="showModal" x-cloak
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0"
                                 x-transition:enter-end="opacity-100"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100"
                                 x-transition:leave-end="opacity-0"
                                 class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm"
                                 style="background-color: rgba(0,0,0,0.6);"
                                 @click.self="showModal = false">
                                <div x-show="showModal"
                                     x-transition:enter="transition ease-out duration-200"
                                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-150"
                                     x-transition:leave-start="opacity-100 scale-100"
                                     x-transition:leave-end="opacity-0 scale-95"
                                     class="w-full max-w-sm max-h-[85vh] rounded-2xl p-6 flex flex-col"
                                     style="background-color: {{ $theme['background'] }}; color: {{ $theme['foreground'] }}; box-shadow: 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent), 0 20px 60px -15px rgba(0,0,0,0.5);">
                                    <div class="text-base font-semibold mb-2 shrink-0">{{ $link->label }}</div>
                                    <p class="text-sm opacity-70 whitespace-pre-line mb-5 overflow-y-auto min-h-0">{{ $link->description }}</p>
                                    <div class="flex gap-2 shrink-0">
                                        <button type="button" @click="showModal = false"
                                                class="flex-1 rounded-xl py-2.5 text-sm transition hover:brightness-125"
                                                style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 15%, transparent);">
                                            Fechar
                                        </button>
                                        <a href="{{ $link->url }}" target="_blank" rel="noopener" @click="showModal = false"
                                           style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                                           class="ardesk-shine flex-1 text-center rounded-xl py-2.5 text-sm font-semibold transition hover:brightness-110 active:scale-[0.98]">
                                            Continuar
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @break
            @endswitch
        @endforeach

        @if ($links->isEmpty())
            <p class="text-center text-sm opacity-50 py-8">Nenhum módulo ativado ainda.</p>
        @endif
    </div>

    @if ($tenant->plan_tier !== 'premium')
        <div class="ardesk-fade-up text-center" style="animation-delay: {{ 200 + $links->count() * 70 }}ms;">
            <a href="{{ route('signup') }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 text-xs opacity-40 hover:opacity-80 transition">
                Feito com <span class="font-semibold">LSHubs</span> &middot; teste grátis
            </a>
        </div>
    @endif
</div>
