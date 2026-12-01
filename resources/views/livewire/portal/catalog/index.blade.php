@php
    $fg = $theme['foreground'];
    $btn = $theme['button'];
    $bg = $theme['background'];
    $display = "font-family: 'Nunito', ui-rounded, system-ui, sans-serif;";
    $glass = "background-color: color-mix(in srgb, {$fg} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 10%, transparent);";
    $soft = "color: color-mix(in srgb, {$fg} 62%, transparent);";
    $primary = "background-color: {$btn}; color: {$theme['text']};";
    $tenantNow = \App\Support\TenantContext::current();
    $waNumber = preg_replace('/\D/', '', (string) $tenantNow->whatsapp_sender_number);
    $waIcon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4 shrink-0"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.9 9.9 0 0 0 4.75 1.21h.01c5.46 0 9.9-4.45 9.9-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm0 1.67c2.19 0 4.25.85 5.8 2.41a8.2 8.2 0 0 1 2.41 5.83c0 4.55-3.7 8.24-8.24 8.24a8.24 8.24 0 0 1-4.19-1.15l-.3-.18-3.14.82.84-3.06-.2-.32a8.2 8.2 0 0 1-1.26-4.38c0-4.55 3.7-8.21 8.28-8.21Zm-4.53 4.7c-.16 0-.42.06-.64.31-.22.24-.85.83-.85 2.03s.87 2.36 1 2.52c.12.16 1.7 2.72 4.2 3.71 2.08.82 2.5.66 2.95.62.45-.04 1.45-.59 1.65-1.16.2-.57.2-1.06.14-1.16-.06-.1-.22-.16-.46-.28-.24-.12-1.45-.72-1.68-.8-.22-.08-.39-.12-.55.12-.16.24-.63.8-.78.96-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2a7.28 7.28 0 0 1-1.35-1.67c-.14-.24-.01-.37.11-.49.11-.11.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.55-1.36-.76-1.85-.2-.48-.4-.42-.55-.42Z" /></svg>';
    // "R$ 1.399" grande + ",00" pequeno
    $price = function ($value) {
        [$int, $cents] = explode(',', number_format((float) $value, 2, ',', '.'));
        return '<span class="text-[0.62em] font-bold opacity-70">R$</span> '.$int.'<span class="text-[0.62em] font-bold">,'.$cents.'</span>';
    };
@endphp
<div class="-mt-4 pb-6" x-data="{}" wire:loading.class="opacity-60" wire:target="addToCart,decrementFromCart,removeFromCart,checkout,confirmIdentity,confirmReturning,backTo,continueToConfirmation,placeOrder">
    {{-- Cabeçalho --}}
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('portal.hub') }}" aria-label="Voltar" class="ardesk-fade-up inline-flex h-10 w-10 items-center justify-center rounded-full transition hover:scale-105" style="{{ $glass }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
        </a>
        @if ($catalogShowPrices)
            <button type="button" wire:click="openViewOrdersModal" class="ardesk-fade-up inline-flex h-10 items-center gap-2 rounded-full px-4 text-[13px] font-bold transition hover:scale-[1.02]" style="{{ $glass }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z" /></svg>
                Meus pedidos
            </button>
        @endif
    </div>

    @if ($step === 1)
        <p class="ardesk-fade-up mt-6 text-[11px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }}; animation-delay: 40ms;">Catálogo</p>
        <h1 class="ardesk-fade-up mt-2 text-[34px] sm:text-[42px] font-extrabold leading-[1.05] tracking-tight" style="{{ $display }} animation-delay: 80ms;">Nossos produtos</h1>
        <p class="ardesk-fade-up mt-2 text-[15px] font-medium" style="{{ $soft }} animation-delay: 120ms;">
            {{ $catalogShowPrices ? 'Escolha, pague por PIX ou boleto e receba ou retire na loja.' : 'Escolheu? Chame a gente no WhatsApp que a gente resolve.' }}
        </p>
    @else
        <h1 class="ardesk-fade-up mt-6 text-[28px] font-extrabold leading-tight tracking-tight" style="{{ $display }}">Finalizar pedido</h1>
    @endif

    @if ($catalogShowPrices && $step > 1)
        <div class="mt-4 flex items-center gap-1.5">
            @for ($n = 1; $n <= 3; $n++)
                <div class="h-1 flex-1 rounded-full transition-colors duration-300" style="background-color: {{ $step >= $n ? $btn : 'color-mix(in srgb, '.$fg.' 12%, transparent)' }};"></div>
            @endfor
        </div>
    @endif

    <div class="mb-5"></div>

    @error('cart') <p class="text-sm text-red-400 mb-4">{{ $message }}</p> @enderror

    {{-- Passo 1: vitrine + carrinho --}}
    @if ($step === 1)
        @if ($totalActiveProductCount > 0)
            <div class="ardesk-fade-up relative" style="animation-delay: 160ms;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 opacity-45"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                <input type="text" wire:model.live.debounce.400ms="search" placeholder="Buscar produto..."
                       class="h-12 w-full rounded-2xl pl-11 pr-4 text-[16px] font-medium placeholder:font-normal placeholder:opacity-45 focus:outline-none focus:ring-2 transition"
                       style="{{ $glass }} color: {{ $fg }}; --tw-ring-color: {{ $btn }};">
            </div>

            @if ($btuOptions->isNotEmpty())
                <div class="ardesk-fade-up -mx-6 mt-3 flex items-center gap-2 overflow-x-auto px-6 pb-1" style="scrollbar-width: none; animation-delay: 200ms;">
                    <button type="button" wire:click="clearFilters" class="shrink-0 rounded-full px-4 py-2 text-[13px] font-bold transition" style="{{ $btuFilter === '' && $search === '' ? $primary : $glass }}">Todos</button>
                    @foreach ($btuOptions as $btu)
                        <button type="button" wire:click="setBtuFilter('{{ $btu }}')" class="shrink-0 rounded-full px-4 py-2 text-[13px] font-bold transition"
                                style="{{ $btuFilter === $btu ? $primary : $glass }}">{{ number_format((int) $btu, 0, ',', '.') }} BTUs</button>
                    @endforeach
                </div>
            @endif

            @if ($climateProducts->isNotEmpty() && $search === '' && $btuFilter === '')
                @include('livewire.portal.catalog._leo-ambiente')
            @endif

            <p class="mt-4 text-[12.5px] font-semibold" style="{{ $soft }}">
                {{ $products->count() }} {{ $products->count() === 1 ? 'produto' : 'produtos' }}{{ $search !== '' || $btuFilter !== '' ? ' encontrados' : '' }}
            </p>
        @endif

        @if ($products->isEmpty())
            <div class="mt-4 rounded-3xl p-10 text-center" style="{{ $glass }}">
                @if ($totalActiveProductCount > 0)
                    <p class="text-[15px] font-bold">Nenhum produto encontrado.</p>
                    <button type="button" wire:click="clearFilters" class="mt-3 text-[13px] font-bold underline" style="color: {{ $btn }};">Limpar busca e filtros</button>
                @else
                    <p class="text-[15px] font-bold" style="{{ $soft }}">Nenhum produto disponível no momento.</p>
                @endif
            </div>
        @else
            {{-- "Últimas unidades" só ajuda quando é exceção: loja que tem 1 de cada não marca tudo. --}}
            @php
                $lowStockIsRare = $products->filter(fn ($p) => $p->stock_quantity !== null && $p->stock_quantity > 0 && $p->stock_quantity <= 2)->count() * 3 <= $products->count();
            @endphp
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                @foreach ($products as $product)
                    @php
                        $qtyInCart = $cart[$product->id] ?? 0;
                        $soldOut = $product->stock_quantity !== null && $product->stock_quantity <= 0;
                        $lastUnits = $lowStockIsRare && ! $soldOut && $product->stock_quantity !== null && $product->stock_quantity <= 2;
                        $canCart = $catalogShowPrices && ! $product->hide_price && ! $soldOut;
                        $waText = $product->hide_price
                            ? "Olá! Gostaria de saber o preço do {$product->name}."
                            : "Olá! Tenho interesse no {$product->name} (R$ ".number_format($product->price, 2, ',', '.').').';
                    @endphp
                    <div class="ardesk-fade-up group relative flex flex-col overflow-hidden rounded-3xl transition hover:-translate-y-0.5"
                         style="{{ $glass }} animation-delay: {{ min($loop->index, 8) * 40 }}ms;" wire:key="product-{{ $product->id }}">
                        <button type="button" wire:click="viewProduct({{ $product->id }})" class="relative block aspect-[4/5] w-full overflow-hidden" aria-label="Ver {{ $product->name }}">
                            @if ($product->photoUrl())
                                <img src="{{ $product->photoThumbUrl() }}" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.04] {{ $soldOut ? 'grayscale opacity-60' : '' }}">
                            @else
                                <span class="flex h-full w-full items-center justify-center" style="background-color: color-mix(in srgb, {{ $fg }} 6%, transparent);">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" class="h-10 w-10 opacity-25"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75 7.5 10.5l4.5 4.5m0 0 3-3 3.75 3.75M4.5 21h15a1.5 1.5 0 0 0 1.5-1.5V4.5A1.5 1.5 0 0 0 19.5 3h-15A1.5 1.5 0 0 0 3 4.5v15A1.5 1.5 0 0 0 4.5 21Z" /></svg>
                                </span>
                            @endif
                            @if ($soldOut)
                                <span class="absolute left-2.5 top-2.5 rounded-full bg-black/70 px-2.5 py-1 text-[11px] font-bold text-white backdrop-blur">Esgotado</span>
                            @elseif ($lastUnits)
                                <span class="absolute left-2.5 top-2.5 rounded-full px-2.5 py-1 text-[11px] font-bold backdrop-blur" style="{{ $primary }}">Últimas unidades</span>
                            @endif
                            @if ($qtyInCart > 0)
                                <span class="absolute right-2.5 top-2.5 flex h-7 min-w-7 items-center justify-center rounded-full px-2 text-[12px] font-extrabold shadow-lg" style="{{ $primary }}">{{ $qtyInCart }}</span>
                            @endif
                        </button>

                        <div class="flex flex-1 flex-col p-3.5">
                            <button type="button" wire:click="viewProduct({{ $product->id }})" class="text-left">
                                <h3 class="line-clamp-2 min-h-[2.5em] text-[14px] font-bold leading-tight">{{ $product->name }}</h3>
                            </button>
                            <div class="mt-auto flex items-end justify-between gap-2 pt-3">
                                <div class="min-w-0">
                                    @if ($product->hide_price)
                                        <span class="text-[13px] font-bold" style="{{ $soft }}">Sob consulta</span>
                                    @else
                                        <span class="block truncate text-[19px] font-extrabold leading-none tracking-tight" style="{{ $display }}">{!! $price($product->price) !!}</span>
                                    @endif
                                </div>

                                @if ($canCart)
                                    @if ($qtyInCart > 0)
                                        <div class="flex shrink-0 items-center rounded-full" style="{{ $glass }}">
                                            <button type="button" wire:click="decrementFromCart({{ $product->id }})" aria-label="Tirar um" class="flex h-9 w-8 items-center justify-center text-lg font-bold">−</button>
                                            <button type="button" wire:click="addToCart({{ $product->id }})" aria-label="Mais um" class="flex h-9 w-8 items-center justify-center text-lg font-bold disabled:opacity-30" @disabled($product->stock_quantity !== null && $qtyInCart >= $product->stock_quantity)>+</button>
                                        </div>
                                    @else
                                        <button type="button" wire:click="addToCart({{ $product->id }})" aria-label="Adicionar ao carrinho"
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full shadow-lg transition hover:scale-105 active:scale-95" style="{{ $primary }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                                        </button>
                                    @endif
                                @elseif ($waNumber && ! $soldOut)
                                    <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener" aria-label="{{ $product->hide_price ? 'Saiba mais' : 'Comprar no WhatsApp' }}"
                                       class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full shadow-lg transition hover:scale-105 active:scale-95" style="{{ $primary }}">{!! $waIcon !!}</a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($waNumber && $totalActiveProductCount > 0)
            <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode('Olá! Vi o catálogo e queria uma ajuda pra escolher.') }}" target="_blank" rel="noopener"
               class="mt-8 flex items-center gap-4 rounded-3xl p-5 transition hover:scale-[1.01]" style="{{ $glass }}">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl" style="{{ $primary }}">{!! $waIcon !!}</span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[15px] font-extrabold">Ficou na dúvida?</span>
                    <span class="block text-[13px] font-medium" style="{{ $soft }}">A gente te ajuda a escolher o ideal pelo WhatsApp.</span>
                </span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 opacity-50"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
            </a>
        @endif

        @if ($cartCount > 0)
            <div class="sticky bottom-4 z-30 mt-6" x-data="{ open: false }">
                <div class="ardesk-fade-up overflow-hidden rounded-3xl" style="background-color: {{ $bg }}; box-shadow: 0 0 0 1px color-mix(in srgb, {{ $fg }} 14%, transparent), 0 24px 50px -18px rgba(0,0,0,0.55);">
                    <div x-show="open" x-collapse x-cloak>
                        <div class="space-y-2 px-4 pt-4">
                            @foreach ($cartLines as $line)
                                <div class="flex items-center justify-between gap-3 text-[13px]">
                                    <span class="min-w-0 truncate" style="{{ $soft }}">{{ $line['quantity'] }}× {{ $line['product']->name }}</span>
                                    <span class="shrink-0 font-bold tabular-nums">R$ {{ number_format($line['subtotal'], 2, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-3">
                        <button type="button" @click="open = ! open" class="min-w-0 flex-1 px-1 text-left">
                            <span class="block text-[12px] font-bold" style="{{ $soft }}">{{ $cartCount }} {{ $cartCount === 1 ? 'item' : 'itens' }} · <span class="underline" x-text="open ? 'esconder' : 'ver'"></span></span>
                            <span class="block text-[19px] font-extrabold leading-tight" style="{{ $display }}">{!! $price($cartTotal) !!}</span>
                        </button>
                        <button type="button" wire:click="checkout" class="ardesk-shine flex h-12 shrink-0 items-center gap-2 rounded-2xl px-6 text-[15px] font-extrabold transition hover:brightness-110 active:scale-[0.98]" style="{{ $primary }}">
                            Continuar
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @endif

    {{-- Passo 2: retirada/entrega, horário e endereço --}}
    @if ($step === 2)
        <h2 class="text-xs font-semibold uppercase tracking-wide opacity-50 mb-2.5">Como você quer receber?</h2>

        <div class="grid grid-cols-2 gap-3 mb-5">
            <button type="button" wire:click="selectFulfillmentMethod('retirada')"
                    class="rounded-2xl p-4 text-left transition"
                    style="{{ $fulfillmentMethod === 'retirada'
                        ? 'background-color: '.$theme['button'].'; color: '.$theme['text'].';'
                        : 'box-shadow: inset 0 0 0 1px color-mix(in srgb, '.$theme['foreground'].' 12%, transparent); opacity: 0.8;' }}">
                <div class="text-sm font-semibold">Retirar na loja</div>
                <div class="text-xs opacity-70 mt-0.5">Sem custo extra</div>
            </button>
            <button type="button" wire:click="selectFulfillmentMethod('entrega')" @disabled(! $deliveryAvailable)
                    class="rounded-2xl p-4 text-left transition disabled:opacity-30"
                    style="{{ $fulfillmentMethod === 'entrega'
                        ? 'background-color: '.$theme['button'].'; color: '.$theme['text'].';'
                        : 'box-shadow: inset 0 0 0 1px color-mix(in srgb, '.$theme['foreground'].' 12%, transparent); opacity: 0.8;' }}">
                <div class="text-sm font-semibold">Receber em casa</div>
                <div class="text-xs opacity-70 mt-0.5">{{ $deliveryAvailable ? 'Escolha o horário' : 'Loja ainda não configurou entrega' }}</div>
            </button>
        </div>

        @if ($fulfillmentMethod === 'entrega')
            <h2 class="text-xs font-semibold uppercase tracking-wide opacity-50 mb-2.5">Horário de entrega</h2>

            @if (empty($slotsByDate))
                <p class="text-sm opacity-50 mb-5">Nenhum horário disponível nos próximos dias.</p>
            @else
                <div class="relative mb-5" x-data="{
                        atEnd: false,
                        checkEnd() { this.atEnd = $refs.dayScroller.scrollLeft + $refs.dayScroller.clientWidth >= $refs.dayScroller.scrollWidth - 4; },
                        scrollNext() { $refs.dayScroller.scrollBy({ left: 220, behavior: 'smooth' }); }
                     }" x-init="checkEnd()">
                    <div x-ref="dayScroller" @scroll="checkEnd()" class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1" style="scrollbar-width: none;">
                        @foreach (array_keys($slotsByDate) as $date)
                            @php($carbonDate = \Illuminate\Support\Carbon::parse($date))
                            <button type="button" wire:click="selectDate('{{ $date }}')" wire:key="date-{{ $date }}"
                                    class="shrink-0 flex flex-col items-center justify-center rounded-2xl w-16 py-2.5 transition"
                                    style="{{ $date === $selectedDate
                                        ? 'background-color: '.$theme['button'].'; color: '.$theme['text'].';'
                                        : 'box-shadow: inset 0 0 0 1px color-mix(in srgb, '.$theme['foreground'].' 12%, transparent); opacity: 0.75;' }}">
                                <span class="text-[10px] uppercase tracking-wide font-medium">{{ $carbonDate->translatedFormat('D') }}</span>
                                <span class="text-lg font-semibold leading-tight mt-0.5">{{ $carbonDate->format('d') }}</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="pointer-events-none absolute right-0 top-0 bottom-1 w-10 transition-opacity duration-200"
                         x-show="!atEnd" x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
                         style="background: linear-gradient(to right, transparent, {{ $theme['background'] }});"></div>
                    <button type="button" x-show="!atEnd" x-cloak @click="scrollNext()"
                            class="absolute right-0 top-1/2 -translate-y-1/2 flex h-7 w-7 items-center justify-center rounded-full transition"
                            style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent); color: {{ $theme['foreground'] }};">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>
                </div>

                @error('selectedSlotStartsAt') <p class="text-sm text-red-400 mb-3">{{ $message }}</p> @enderror

                @include('livewire.portal.catalog._period-slots')
            @endif

            <h2 class="text-xs font-semibold uppercase tracking-wide opacity-50 mb-2.5">Endereço de entrega</h2>
            <div class="space-y-2.5 mb-6">
                <input type="text" wire:model="deliveryAddressLine" placeholder="Rua"
                       class="w-full rounded-xl px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                       style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                @error('deliveryAddressLine') <p class="text-xs text-red-400">{{ $message }}</p> @enderror

                <div class="grid grid-cols-2 gap-2.5">
                    <input type="text" wire:model="deliveryAddressNumber" placeholder="Número"
                           class="w-full rounded-xl px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                           style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                    <input type="text" wire:model="deliveryAddressNeighborhood" placeholder="Bairro"
                           class="w-full rounded-xl px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                           style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                </div>
                @error('deliveryAddressNumber') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                @error('deliveryAddressNeighborhood') <p class="text-xs text-red-400">{{ $message }}</p> @enderror

                <input type="text" wire:model="deliveryComplement" placeholder="Complemento (apto, bloco, sala... opcional)"
                       class="w-full rounded-xl px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                       style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                @error('deliveryComplement') <p class="text-xs text-red-400">{{ $message }}</p> @enderror

                <div class="grid grid-cols-[1fr_70px_100px] gap-2.5">
                    <input type="text" wire:model="deliveryAddressCity" placeholder="Cidade"
                           class="w-full rounded-xl px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                           style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                    <input type="text" wire:model="deliveryAddressState" placeholder="UF" maxlength="2"
                           class="w-full rounded-xl px-3.5 py-3 text-sm text-center placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                           style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                    <input type="text" wire:model="deliveryAddressZip" placeholder="CEP"
                           class="w-full rounded-xl px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                           style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                </div>
                @error('deliveryAddressCity') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                @error('deliveryAddressState') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                @error('deliveryAddressZip') <p class="text-xs text-red-400">{{ $message }}</p> @enderror

                @if ($deliveryFeeAvailable)
                    <div x-data="{
                            requesting: false,
                            request() {
                                this.requesting = true;
                                if (! ('geolocation' in navigator)) {
                                    this.requesting = false;
                                    $wire.locationPermissionWasDenied();
                                    return;
                                }
                                navigator.geolocation.getCurrentPosition(
                                    (pos) => { this.requesting = false; $wire.useDeviceLocation(pos.coords.latitude, pos.coords.longitude); },
                                    () => { this.requesting = false; $wire.locationPermissionWasDenied(); },
                                    { enableHighAccuracy: true, timeout: 10000 }
                                );
                            }
                         }">
                        @if ($deviceLatitude !== null)
                            <div class="flex items-center justify-between gap-2 rounded-xl px-3.5 py-3"
                                 style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 6%, transparent);">
                                <span class="text-sm flex items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 opacity-60">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                    </svg>
                                    Localização capturada
                                </span>
                                <button type="button" wire:click="resetDeviceLocation" class="text-xs underline opacity-60 hover:opacity-100 transition">
                                    Usar outro endereço
                                </button>
                            </div>
                        @else
                            <button type="button" @click="request()" :disabled="requesting"
                                    style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent);"
                                    class="w-full flex items-center justify-center gap-2 rounded-xl py-3 text-sm font-medium transition disabled:opacity-50">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                </svg>
                                <span x-text="requesting ? 'Buscando localização...' : 'Usar minha localização atual'"></span>
                            </button>

                            @if ($locationPermissionDenied)
                                <p class="text-xs text-amber-400 mt-2">Não conseguimos acessar sua localização. Cole o link do Google Maps abaixo.</p>
                            @endif

                            <p class="text-xs opacity-50 mt-2.5 mb-1.5">ou cole o link da sua localização no Google Maps</p>
                            <input type="text" wire:model="deliveryMapsUrl" placeholder="Link do Google Maps"
                                   class="w-full rounded-xl px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                        @endif

                        @error('deliveryMapsUrl') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror

                        @if ($deliveryFee !== null)
                            <p class="text-xs mt-2" style="color: {{ $theme['button'] }};">
                                Taxa de entrega estimada: R$ {{ number_format($deliveryFee, 2, ',', '.') }} ({{ number_format($deliveryDistanceKm, 1, ',', '.') }} km)
                            </p>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <div class="flex gap-2">
            <button type="button" wire:click="backTo(1)"
                    class="rounded-xl px-4 py-3 text-sm transition"
                    style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 15%, transparent);">
                Voltar
            </button>
            <button type="button" wire:click="continueToConfirmation"
                    style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                    class="ardesk-shine flex-1 rounded-xl font-semibold py-3 text-sm transition hover:brightness-110 active:scale-[0.98]">
                Continuar
            </button>
        </div>
    @endif

    {{-- Passo 3: confirmação + pagamento --}}
    @if ($step === 3 && ! $placedOrder)
        <h2 class="text-xs font-semibold uppercase tracking-wide opacity-50 mb-2.5">Revise seu pedido</h2>

        {{-- Breadcrumb da escolha feita no passo 2 -- clicar volta e permite trocar. --}}
        <div class="flex flex-wrap items-center gap-1.5 mb-4 text-xs">
            <button type="button" wire:click="backTo(2)"
                    class="rounded-full px-3 py-1.5 transition hover:brightness-110"
                    style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent);">
                {{ $fulfillmentMethod === 'entrega' ? 'Receber em casa' : 'Retirar na loja' }}
            </button>
            @if ($fulfillmentMethod === 'entrega' && $selectedSlotLabel)
                <span class="opacity-30">/</span>
                <button type="button" wire:click="backTo(2)"
                        class="rounded-full px-3 py-1.5 transition hover:brightness-110"
                        style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent);">
                    {{ $selectedSlotLabel }}
                </button>
            @endif
        </div>

        <div class="rounded-2xl p-4 mb-4 space-y-2"
             style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
            @foreach ($cartLines as $line)
                <div class="flex items-center justify-between text-sm">
                    <span class="opacity-70">{{ $line['quantity'] }}&times; {{ $line['product']->name }}</span>
                    <span>R$ {{ number_format($line['subtotal'], 2, ',', '.') }}</span>
                </div>
            @endforeach
            @if ($fulfillmentMethod === 'entrega' && $deliveryFee)
                <div class="flex items-center justify-between text-sm">
                    <span class="opacity-70">Entrega ({{ number_format($deliveryDistanceKm, 1, ',', '.') }} km)</span>
                    <span>R$ {{ number_format($deliveryFee, 2, ',', '.') }}</span>
                </div>
            @endif
            <div class="flex items-center justify-between text-sm font-semibold pt-2 border-t" style="border-color: color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                <span>Total</span>
                <span>R$ {{ number_format($cartTotal + ($fulfillmentMethod === 'entrega' ? (float) $deliveryFee : 0), 2, ',', '.') }}</span>
            </div>
        </div>

        <div class="rounded-2xl p-4 mb-6" style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
            @if ($fulfillmentMethod === 'entrega')
                <div class="text-sm font-medium mb-1">Entrega</div>
                <div class="text-xs opacity-70">{{ $selectedSlotLabel }}</div>
                <div class="text-xs opacity-70 mt-1">
                    {{ $deliveryAddressLine }}, {{ $deliveryAddressNumber }}@if($deliveryComplement) ({{ $deliveryComplement }})@endif &middot; {{ $deliveryAddressNeighborhood }}<br>
                    {{ $deliveryAddressCity }}/{{ $deliveryAddressState }} &middot; {{ $deliveryAddressZip }}
                </div>
            @else
                <div class="text-sm font-medium">Retirada na loja</div>
            @endif
        </div>

        <div class="flex gap-2">
            <button type="button" wire:click="backTo(2)"
                    class="rounded-xl px-4 py-3 text-sm transition"
                    style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 15%, transparent);">
                Voltar
            </button>
            <button type="button" wire:click="placeOrder"
                    style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                    class="ardesk-shine flex-1 rounded-xl font-semibold py-3 text-sm transition hover:brightness-110 active:scale-[0.98]">
                Confirmar pedido
            </button>
        </div>
    @endif

    @include('livewire.portal.catalog._placed-order')

    @include('livewire.portal.catalog._product-modal')

    {{-- "Ver meus pedidos" modal --}}
    @if ($showViewOrdersModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm" style="background-color: rgba(0,0,0,0.6);"
             wire:click.self="closeViewOrdersModal">
            <div class="w-full max-w-sm rounded-2xl p-6"
                 style="background-color: {{ $theme['background'] }}; color: {{ $theme['foreground'] }}; box-shadow: 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent), 0 20px 60px -15px rgba(0,0,0,0.5);">
                <div class="flex items-start justify-between gap-3 mb-1">
                    <p class="text-sm font-semibold">Ver meus pedidos</p>
                    <button type="button" wire:click="closeViewOrdersModal" class="shrink-0 opacity-50 hover:opacity-100 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <p class="text-xs opacity-60 mb-4">Digite o CPF que você usou pra pedir.</p>

                <form wire:submit="viewMyOrders" class="space-y-3">
                    <div>
                        <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="viewOrdersCpf" placeholder="Seu CPF" autofocus
                               class="w-full rounded-xl px-4 py-3.5 text-base text-center tracking-wider placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                               style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                        @error('viewOrdersCpf') <p class="text-xs text-red-400 mt-1.5 text-center">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit"
                            style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                            class="ardesk-shine w-full rounded-xl font-semibold py-3.5 text-sm transition hover:brightness-110 active:scale-[0.98]">
                        Ver pedidos
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal de identificação -- aparece na hora de continuar do carrinho. --}}
    @if ($pendingCheckout)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm" style="background-color: rgba(0,0,0,0.6);"
             wire:click.self="closeIdentifyModal">
            <div class="w-full max-w-sm max-h-[85vh] overflow-y-auto rounded-2xl p-6"
                 style="background-color: {{ $theme['background'] }}; color: {{ $theme['foreground'] }}; box-shadow: 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent), 0 20px 60px -15px rgba(0,0,0,0.5);">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <div class="text-sm font-semibold">{{ $cartCount }} item(ns)</div>
                        <div class="text-xs opacity-60 mt-0.5">Total: R$ {{ number_format($cartTotal, 2, ',', '.') }}</div>
                    </div>
                    <button type="button" wire:click="closeIdentifyModal" class="shrink-0 opacity-50 hover:opacity-100 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex gap-1 rounded-xl p-1 mb-4"
                     style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 6%, transparent);">
                    <button type="button" wire:click="setIdentifyMode('returning')"
                            class="flex-1 rounded-lg py-2 text-xs font-medium transition"
                            style="{{ $identifyMode === 'returning' ? 'background-color: '.$theme['button'].'; color: '.$theme['text'].';' : 'opacity: 0.6;' }}">
                        Já sou cliente
                    </button>
                    <button type="button" wire:click="setIdentifyMode('new')"
                            class="flex-1 rounded-lg py-2 text-xs font-medium transition"
                            style="{{ $identifyMode === 'new' ? 'background-color: '.$theme['button'].'; color: '.$theme['text'].';' : 'opacity: 0.6;' }}">
                        Sou novo por aqui
                    </button>
                </div>

                @if ($identifyMode === 'returning')
                    <p class="text-xs opacity-60 mb-3">Só o seu CPF -- leva 10 segundos.</p>
                    <form wire:submit="confirmReturning" class="space-y-3">
                        <div>
                            <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="returningCpf" placeholder="Seu CPF" autofocus
                                   class="w-full rounded-xl px-4 py-3.5 text-base text-center tracking-wider placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                            @error('returningCpf') <p class="text-xs text-red-400 mt-1.5 text-center">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit"
                                style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                                class="ardesk-shine w-full rounded-xl font-semibold py-3.5 text-sm transition hover:brightness-110 active:scale-[0.98]">
                            Continuar
                        </button>
                    </form>
                @else
                    <p class="text-xs opacity-60 mb-3">Leva 10 segundos, prometo.</p>
                    <form wire:submit="confirmIdentity" class="space-y-3">
                        <div class="grid grid-cols-2 gap-2.5">
                            <input type="text" wire:model="identifyName" placeholder="Nome" autofocus
                                   class="w-full rounded-xl px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                            <input type="text" wire:model="identifyLastName" placeholder="Sobrenome"
                                   class="w-full rounded-xl px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                        </div>
                        @error('identifyName') <p class="text-xs text-red-400 -mt-1.5">{{ $message }}</p> @enderror
                        @error('identifyLastName') <p class="text-xs text-red-400 -mt-1.5">{{ $message }}</p> @enderror

                        <div>
                            <input type="text" inputmode="numeric" x-mask="(99) 99999-9999" wire:model="identifyPhone" placeholder="Seu WhatsApp"
                                   class="w-full rounded-xl px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                            @error('identifyPhone') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="identifyCpf" placeholder="Seu CPF"
                                   class="w-full rounded-xl px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                            @error('identifyCpf') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit"
                                style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                                class="ardesk-shine w-full rounded-xl font-semibold py-3.5 text-sm transition hover:brightness-110 active:scale-[0.98]">
                            Continuar
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
