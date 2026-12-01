{{--
    Página do produto. Celular: tela cheia, fotos que dá pra arrastar, botão
    de compra fixo embaixo. Computador: vitrine grande em duas colunas.
    O "voltar" do celular fecha o produto (fica no histórico do navegador).
--}}
@if ($viewingProduct)
    @php
        $vp = $viewingProduct;
        $photos = $vp->photoUrls();
        $qtyInCart = $cart[$vp->id] ?? 0;
        $soldOut = $vp->stock_quantity !== null && $vp->stock_quantity <= 0;
        $canCart = $catalogShowPrices && ! $vp->hide_price && ! $soldOut;
        $haystack = mb_strtolower($vp->name.' '.$vp->description);

        // Etiquetas curtas (capacidade, estado, linhas curtas da descrição) e destaques (linhas longas).
        $lines = array_values(array_filter(array_map(fn ($l) => rtrim(trim(ltrim(trim($l), '•-*✓')), '.'), explode("\n", (string) $vp->description))));
        $chips = [];
        if (preg_match('/(\d{1,2})[.\s]?(\d{3})\s*btu/i', $vp->name, $m)) {
            $chips[] = number_format((int) ($m[1].$m[2]), 0, ',', '.').' BTUs';
        }
        if (str_contains($haystack, 'inverter')) {
            $chips[] = 'Inverter';
        }
        if (str_contains($haystack, 'seminov')) {
            $chips[] = 'Seminovo';
        } elseif (preg_match('/\bnovo\b/u', $haystack)) {
            $chips[] = 'Novo';
        }
        $highlights = [];
        foreach ($lines as $line) {
            if (mb_strlen($line) <= 24) {
                if (! in_array(mb_strtolower($line), array_map('mb_strtolower', $chips), true)) {
                    $chips[] = $line;
                }
            } else {
                $highlights[] = $line;
            }
        }

        $related = $products->where('id', '!=', $vp->id)
            ->sortByDesc(fn ($p) => similar_text(mb_strtolower($p->name), mb_strtolower($vp->name)))
            ->take(8)->values();

        $waText = $soldOut
            ? "Olá! Quero ser avisado quando chegar o {$vp->name}."
            : ($vp->hide_price
                ? "Olá! Gostaria de saber o preço do {$vp->name}."
                : "Olá! Tenho interesse no {$vp->name} (R$ ".number_format($vp->price, 2, ',', '.').').');
        $waLabel = $soldOut ? 'Avisar quando chegar' : ($vp->hide_price ? 'Perguntar o preço' : 'Comprar no WhatsApp');
        $nPhotos = max(count($photos), 1);
    @endphp

    <div data-pm class="fixed inset-0 z-50 flex items-stretch justify-center sm:items-center sm:p-6"
         style="background-color: rgba(0,0,0,0.65);" wire:key="product-view-{{ $vp->id }}"
         x-data="{
            i: 0,
            n: {{ $nPhotos }},
            scrolled: false,
            go(k) { const t = this.$refs.track; if (t) t.scrollTo({ left: k * t.clientWidth, behavior: 'smooth' }); },
            sync() { const t = this.$refs.track; if (t) this.i = Math.round(t.scrollLeft / t.clientWidth); },
            close() { if (window.__pmPushed) { history.back(); } else { this.$wire.closeProductModal(); } },
            share() {
                const data = { title: @js($vp->name), url: location.href };
                if (navigator.share) { navigator.share(data).catch(() => {}); return; }
                navigator.clipboard && navigator.clipboard.writeText(location.href);
            },
            init() {
                document.documentElement.style.overflow = 'hidden';
                {{-- Uma entrada no histórico por abertura (trocar de produto pelas sugestões não empilha). --}}
                if (! window.__pmPushed) { history.pushState({ ...(history.state || {}), pm: true }, ''); window.__pmPushed = true; }
                if (! window.__pmBound) {
                    window.__pmBound = true;
                    const wire = this.$wire;
                    window.addEventListener('popstate', () => {
                        if (! window.__pmPushed) return;
                        window.__pmPushed = false;
                        if (document.querySelector('[data-pm]')) wire.closeProductModal();
                    });
                }
            },
            destroy() { setTimeout(() => { if (! document.querySelector('[data-pm]')) document.documentElement.style.overflow = ''; }, 0); }
         }"
         @click.self="close()" @keydown.escape.window="close()">

        <div class="ardesk-fade-up relative flex h-full w-full flex-col overflow-hidden sm:h-[min(88vh,760px)] sm:max-w-5xl sm:flex-row sm:rounded-[32px]"
             style="background-color: {{ $bg }}; color: {{ $fg }}; box-shadow: 0 40px 100px -30px rgba(0,0,0,0.7);">

            {{-- Barra de cima (sobre a foto) --}}
            <div class="pointer-events-none absolute inset-x-0 top-0 z-20 flex items-center justify-between gap-3 p-3 transition-colors duration-200 sm:right-auto sm:p-4"
                 :style="scrolled ? 'background-color: {{ $bg }}; box-shadow: 0 1px 0 color-mix(in srgb, {{ $fg }} 10%, transparent)' : ''" style="padding-top: max(0.75rem, env(safe-area-inset-top));">
                <button type="button" @click="close()" aria-label="Voltar" class="pointer-events-auto flex h-11 w-11 items-center justify-center rounded-full backdrop-blur-md transition hover:scale-105" style="background-color: rgba(0,0,0,0.38); color: #fff;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5 sm:hidden"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="hidden h-5 w-5 sm:block"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
                <span x-show="scrolled" x-transition.opacity x-cloak class="min-w-0 flex-1 truncate text-[15px] font-extrabold sm:hidden" style="{{ $display }}">{{ $vp->name }}</span>
                <button type="button" @click="share()" aria-label="Compartilhar" class="pointer-events-auto flex h-11 w-11 items-center justify-center rounded-full backdrop-blur-md transition hover:scale-105 sm:hidden" style="background-color: rgba(0,0,0,0.38); color: #fff;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 8.25H7.5a2.25 2.25 0 0 0-2.25 2.25v9a2.25 2.25 0 0 0 2.25 2.25h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25H15m0-3-3-3m0 0-3 3m3-3V15" /></svg>
                </button>
            </div>

            {{-- Rolagem (celular: tudo rola junto; computador: só a coluna de informações) --}}
            <div data-pm-scroll @scroll.passive="scrolled = $el.scrollTop > 280" class="min-h-0 flex-1 overflow-y-auto sm:flex sm:overflow-hidden">

                {{-- Galeria --}}
                <div class="relative sm:flex sm:w-[54%] sm:shrink-0 sm:flex-col" style="background-color: color-mix(in srgb, {{ $fg }} 5%, transparent);">
                    <div class="relative aspect-[4/5] w-full sm:aspect-auto sm:min-h-0 sm:flex-1">
                        <div x-ref="track" @scroll.debounce.60ms="sync()" class="flex h-full w-full snap-x snap-mandatory overflow-x-auto" style="scrollbar-width: none;">
                            @forelse ($photos as $url)
                                <div class="relative h-full w-full shrink-0 snap-center overflow-hidden">
                                    <img src="{{ $url }}" alt="" aria-hidden="true" class="absolute inset-0 h-full w-full scale-110 object-cover opacity-60 blur-2xl">
                                    <img src="{{ $url }}" alt="{{ $vp->name }}" decoding="async" class="relative h-full w-full object-cover sm:object-contain {{ $soldOut ? 'grayscale' : '' }}">
                                </div>
                            @empty
                                <div class="flex h-full w-full items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" class="h-16 w-16 opacity-20"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75 7.5 10.5l4.5 4.5m0 0 3-3 3.75 3.75M4.5 21h15a1.5 1.5 0 0 0 1.5-1.5V4.5A1.5 1.5 0 0 0 19.5 3h-15A1.5 1.5 0 0 0 3 4.5v15A1.5 1.5 0 0 0 4.5 21Z" /></svg>
                                </div>
                            @endforelse
                        </div>

                        @if (count($photos) > 1)
                            <span class="absolute bottom-9 right-4 rounded-full px-2.5 py-1 text-[12px] font-bold text-white backdrop-blur-md sm:bottom-4" style="background-color: rgba(0,0,0,0.45);"><span x-text="i + 1"></span>/{{ count($photos) }}</span>
                            <button type="button" x-show="i > 0" @click="go(i - 1)" aria-label="Foto anterior" class="absolute left-4 top-1/2 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full backdrop-blur-md sm:flex" style="background-color: rgba(0,0,0,0.38); color: #fff;">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="m15.75 19.5-7.5-7.5 7.5-7.5" /></svg>
                            </button>
                            <button type="button" x-show="i < n - 1" @click="go(i + 1)" aria-label="Próxima foto" class="absolute right-4 top-1/2 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full backdrop-blur-md sm:flex" style="background-color: rgba(0,0,0,0.38); color: #fff;">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                            </button>
                        @endif
                    </div>

                    @if (count($photos) > 1)
                        <div class="hidden shrink-0 gap-2 p-4 sm:flex">
                            @foreach ($photos as $k => $url)
                                <button type="button" @click="go({{ $k }})" aria-label="Foto {{ $k + 1 }}" class="h-16 w-16 overflow-hidden rounded-2xl transition"
                                        :style="i === {{ $k }} ? 'box-shadow: 0 0 0 2px {{ $btn }}; opacity: 1' : 'opacity: .55'">
                                    <img src="{{ $url }}" alt="" class="h-full w-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Informações --}}
                <div class="relative -mt-6 rounded-t-[28px] sm:mt-0 sm:flex sm:min-h-0 sm:min-w-0 sm:flex-1 sm:flex-col sm:rounded-none" style="background-color: {{ $bg }};">
                    <div class="px-5 pb-6 pt-6 sm:min-h-0 sm:flex-1 sm:overflow-y-auto sm:px-9 sm:pt-10">
                        @if ($chips || $soldOut)
                            <div class="flex flex-wrap gap-1.5">
                                @if ($soldOut)
                                    <span class="rounded-full bg-black/75 px-3 py-1 text-[12px] font-bold text-white">Esgotado</span>
                                @endif
                                @foreach ($chips as $chip)
                                    <span class="rounded-full px-3 py-1 text-[12px] font-bold" style="background-color: color-mix(in srgb, {{ $btn }} 12%, transparent); color: {{ $btn }};">{{ $chip }}</span>
                                @endforeach
                            </div>
                        @endif

                        <h2 class="mt-3 text-[26px] font-extrabold leading-[1.1] tracking-tight sm:text-[32px]" style="{{ $display }}">{{ $vp->name }}</h2>

                        <div class="mt-4 rounded-3xl p-4" style="{{ $glass }}">
                            @if ($vp->hide_price)
                                <p class="text-[13px] font-bold" style="{{ $soft }}">Preço</p>
                                <p class="mt-0.5 text-[20px] font-extrabold" style="{{ $display }}">Sob consulta</p>
                                <p class="mt-1 text-[13px] font-medium" style="{{ $soft }}">Chama a gente no WhatsApp que passamos o valor na hora.</p>
                            @else
                                <p class="text-[13px] font-bold" style="{{ $soft }}">Preço</p>
                                <p class="mt-0.5 text-[34px] font-extrabold leading-none tracking-tight" style="{{ $display }} color: {{ $btn }};">{!! $price($vp->price) !!}</p>
                                @if ($catalogShowPrices && ! $soldOut)
                                    <p class="mt-2 text-[13px] font-medium" style="{{ $soft }}">Pague por PIX ou boleto · retire na loja ou receba em casa</p>
                                @endif
                            @endif
                        </div>

                        @if ($highlights)
                            <h3 class="mt-7 text-[12px] font-extrabold uppercase tracking-[0.14em]" style="{{ $soft }}">Destaques</h3>
                            <ul class="mt-3 space-y-3">
                                @foreach ($highlights as $line)
                                    <li class="flex items-start gap-3 text-[15px] font-medium leading-snug">
                                        <span class="mt-[1px] flex h-6 w-6 shrink-0 items-center justify-center rounded-full" style="background-color: color-mix(in srgb, {{ $btn }} 14%, transparent); color: {{ $btn }};">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                        </span>
                                        <span>{{ $line }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($waNumber)
                            <div class="mt-7 flex items-center gap-3 rounded-3xl p-4" style="{{ $glass }}">
                                @if ($tenantNow->logoUrl())
                                    <img src="{{ $tenantNow->logoUrl() }}" alt="" class="h-11 w-11 shrink-0 rounded-2xl object-cover">
                                @else
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl text-[16px] font-extrabold" style="{{ $primary }}">{{ mb_strtoupper(mb_substr($tenantNow->name, 0, 1)) }}</span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[14px] font-extrabold">{{ $tenantNow->name }}</p>
                                    <p class="text-[12.5px] font-medium" style="{{ $soft }}">Dúvida sobre esse produto? Fale direto com a loja.</p>
                                </div>
                            </div>
                        @endif

                        @if ($related->isNotEmpty())
                            <h3 class="mt-8 text-[12px] font-extrabold uppercase tracking-[0.14em]" style="{{ $soft }}">Você também pode gostar</h3>
                            <div class="-mx-5 mt-3 flex gap-3 overflow-x-auto px-5 pb-1 sm:-mx-9 sm:px-9" style="scrollbar-width: none;">
                                @foreach ($related as $rp)
                                    <button type="button" wire:click="viewProduct({{ $rp->id }})" class="w-[136px] shrink-0 text-left">
                                        <span class="block aspect-square overflow-hidden rounded-2xl" style="background-color: color-mix(in srgb, {{ $fg }} 6%, transparent);">
                                            @if ($rp->photoUrl())
                                                <img src="{{ $rp->photoThumbUrl() }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                            @endif
                                        </span>
                                        <span class="mt-2 line-clamp-2 block text-[12.5px] font-bold leading-tight">{{ $rp->name }}</span>
                                        <span class="mt-1 block text-[14px] font-extrabold" style="{{ $display }}">{!! $rp->hide_price ? '<span class="text-[12px]">Sob consulta</span>' : $price($rp->price) !!}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Compra (fixa) --}}
                    <div class="sticky bottom-0 z-10 shrink-0 px-5 pt-3 sm:px-9 sm:pb-7" style="background-color: {{ $bg }}; padding-bottom: max(1rem, env(safe-area-inset-bottom)); box-shadow: 0 -1px 0 color-mix(in srgb, {{ $fg }} 8%, transparent), 0 -20px 30px -20px rgba(0,0,0,0.15);">
                        <div class="flex items-center gap-2.5">
                            @if ($canCart)
                                @if ($qtyInCart > 0)
                                    <div class="flex h-[3.25rem] shrink-0 items-center rounded-2xl" style="{{ $glass }}">
                                        <button type="button" wire:click="decrementFromCart({{ $vp->id }})" aria-label="Tirar um" class="flex h-full w-11 items-center justify-center text-xl font-bold">−</button>
                                        <span class="w-6 text-center text-[16px] font-extrabold tabular-nums">{{ $qtyInCart }}</span>
                                        <button type="button" wire:click="addToCart({{ $vp->id }})" aria-label="Mais um" class="flex h-full w-11 items-center justify-center text-xl font-bold disabled:opacity-30" @disabled($vp->stock_quantity !== null && $qtyInCart >= $vp->stock_quantity)>+</button>
                                    </div>
                                    <button type="button" @click="close()" class="ardesk-shine flex h-[3.25rem] min-w-0 flex-1 items-center justify-center gap-2 rounded-2xl text-[15px] font-extrabold transition hover:brightness-110" style="{{ $primary }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                        No carrinho
                                    </button>
                                @else
                                    @if ($waNumber)
                                        <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener" aria-label="{{ $waLabel }}"
                                           class="flex h-[3.25rem] w-[3.25rem] shrink-0 items-center justify-center rounded-2xl transition hover:brightness-110" style="{{ $glass }}"><span class="sr-only">{{ $waLabel }}</span>{!! $waIcon !!}</a>
                                    @endif
                                    <button type="button" wire:click="addToCart({{ $vp->id }})" class="ardesk-shine flex h-[3.25rem] min-w-0 flex-1 items-center justify-center gap-2 rounded-2xl text-[15px] font-extrabold transition hover:brightness-110 active:scale-[0.98]" style="{{ $primary }}">
                                        Adicionar ao carrinho
                                    </button>
                                @endif
                            @elseif ($waNumber)
                                <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener"
                                   class="ardesk-shine flex h-[3.25rem] w-full items-center justify-center gap-2 rounded-2xl text-[15px] font-extrabold transition hover:brightness-110 active:scale-[0.98]" style="{{ $primary }}">
                                    {!! $waIcon !!} {{ $waLabel }}
                                </a>
                            @elseif ($soldOut)
                                <p class="w-full py-3 text-center text-[14px] font-bold" style="{{ $soft }}">Esgotado no momento</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
