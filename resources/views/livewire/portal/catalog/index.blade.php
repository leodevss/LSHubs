<div class="mt-4" x-data="{}" wire:loading.class="opacity-60" wire:target="addToCart,decrementFromCart,removeFromCart,checkout,confirmIdentity,confirmReturning,backTo,continueToConfirmation,placeOrder">
    <a href="{{ route('portal.hub') }}" class="text-xs opacity-60 hover:opacity-100 transition inline-block mb-3">&larr; Voltar</a>
    <h1 class="text-lg font-medium mb-1">Catálogo</h1>
    <p class="text-sm opacity-60 mb-2">Monte seu pedido e finalize com pagamento por PIX ou boleto.</p>

    <button type="button" wire:click="openViewOrdersModal" class="text-xs underline opacity-60 hover:opacity-100 transition">
        Já pediu antes? Ver meus pedidos
    </button>

    <div class="mb-4"></div>

    {{-- Progress bar --}}
    <div class="flex items-center gap-1.5 mb-4">
        @for ($n = 1; $n <= 3; $n++)
            <div class="h-1 flex-1 rounded-full transition-colors duration-300"
                 style="background-color: {{ $step >= $n ? $theme['button'] : 'color-mix(in srgb, '.$theme['foreground'].' 12%, transparent)' }};"></div>
        @endfor
    </div>

    @error('cart') <p class="text-sm text-red-400 mb-4">{{ $message }}</p> @enderror

    {{-- Passo 1: vitrine + carrinho --}}
    @if ($step === 1)
        <h2 class="text-xs font-semibold uppercase tracking-wide opacity-50 mb-2.5">Produtos</h2>

        @if ($products->isEmpty())
            <div class="rounded-2xl p-8 text-center mb-6" style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" class="h-9 w-9 mx-auto opacity-20 mb-2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75 7.5 10.5l4.5 4.5m0 0 3-3 3.75 3.75M4.5 21h15a1.5 1.5 0 0 0 1.5-1.5V4.5A1.5 1.5 0 0 0 19.5 3h-15A1.5 1.5 0 0 0 3 4.5v15A1.5 1.5 0 0 0 4.5 21Z" />
                </svg>
                <p class="text-sm opacity-50">Nenhum produto disponível no momento.</p>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-6">
                @foreach ($products as $product)
                    @php $qtyInCart = $cart[$product->id] ?? 0; $delay = min($loop->index, 8) * 40; @endphp
                    <div class="ardesk-fade-up ardesk-card rounded-2xl overflow-hidden"
                         style="animation-delay: {{ $delay }}ms; --ardesk-glow: color-mix(in srgb, {{ $theme['foreground'] }} 18%, transparent); --ardesk-base-bg: color-mix(in srgb, {{ $theme['foreground'] }} 3%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                        <button type="button" wire:click="viewProduct({{ $product->id }})" class="block w-full">
                            <div class="aspect-square bg-black/10 flex items-center justify-center overflow-hidden">
                                @if ($product->photoUrl())
                                    <img src="{{ $product->photoUrl() }}" class="w-full h-full object-cover">
                                @else
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" class="h-8 w-8 opacity-20">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75 7.5 10.5l4.5 4.5m0 0 3-3 3.75 3.75M4.5 21h15a1.5 1.5 0 0 0 1.5-1.5V4.5A1.5 1.5 0 0 0 19.5 3h-15A1.5 1.5 0 0 0 3 4.5v15A1.5 1.5 0 0 0 4.5 21Z" />
                                    </svg>
                                @endif
                            </div>
                        </button>
                        <div class="p-3">
                            <button type="button" wire:click="viewProduct({{ $product->id }})" class="block text-left w-full">
                                <div class="text-sm font-medium truncate">{{ $product->name }}</div>
                                <div class="text-xs opacity-60 mt-0.5">R$ {{ number_format($product->price, 2, ',', '.') }}</div>
                            </button>

                            @if ($product->stock_quantity <= 0)
                                <div class="text-xs mt-2 opacity-50">Esgotado</div>
                            @elseif ($qtyInCart > 0)
                                <div class="flex items-center justify-between mt-2 rounded-lg px-2 py-1"
                                     style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 6%, transparent);">
                                    <button type="button" wire:click="decrementFromCart({{ $product->id }})" class="w-6 h-6 flex items-center justify-center opacity-70 hover:opacity-100">−</button>
                                    <span class="text-sm font-medium tabular-nums">{{ $qtyInCart }}</span>
                                    <button type="button" wire:click="addToCart({{ $product->id }})" class="w-6 h-6 flex items-center justify-center opacity-70 hover:opacity-100" @disabled($qtyInCart >= $product->stock_quantity)>+</button>
                                </div>
                            @else
                                <button type="button" wire:click="addToCart({{ $product->id }})"
                                        style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                                        class="w-full mt-2 rounded-lg py-1.5 text-xs font-semibold transition hover:brightness-110 active:scale-[0.98]">
                                    Adicionar
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($cartCount > 0)
            <div class="ardesk-fade-up rounded-2xl p-4 sticky bottom-4"
                 style="background-color: {{ $theme['background'] }}; box-shadow: 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 15%, transparent), 0 20px 50px -20px rgba(0,0,0,0.5);">
                <div class="space-y-2 mb-3">
                    @foreach ($cartLines as $line)
                        <div class="flex items-center justify-between text-xs">
                            <span class="opacity-70">{{ $line['quantity'] }}&times; {{ $line['product']->name }}</span>
                            <span>R$ {{ number_format($line['subtotal'], 2, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm font-semibold">Total</span>
                    <span class="text-sm font-semibold">R$ {{ number_format($cartTotal, 2, ',', '.') }}</span>
                </div>
                <button type="button" wire:click="checkout"
                        style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                        class="ardesk-shine w-full rounded-xl font-semibold py-3 text-sm transition hover:brightness-110 active:scale-[0.98]">
                    Continuar
                </button>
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
                       class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                       style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                @error('deliveryAddressLine') <p class="text-xs text-red-400">{{ $message }}</p> @enderror

                <div class="grid grid-cols-2 gap-2.5">
                    <input type="text" wire:model="deliveryAddressNumber" placeholder="Número"
                           class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                           style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                    <input type="text" wire:model="deliveryAddressNeighborhood" placeholder="Bairro"
                           class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                           style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                </div>
                @error('deliveryAddressNumber') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                @error('deliveryAddressNeighborhood') <p class="text-xs text-red-400">{{ $message }}</p> @enderror

                <div class="grid grid-cols-[1fr_70px_100px] gap-2.5">
                    <input type="text" wire:model="deliveryAddressCity" placeholder="Cidade"
                           class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                           style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                    <input type="text" wire:model="deliveryAddressState" placeholder="UF" maxlength="2"
                           class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm text-center placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                           style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                    <input type="text" wire:model="deliveryAddressZip" placeholder="CEP"
                           class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                           style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                </div>
                @error('deliveryAddressCity') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                @error('deliveryAddressState') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                @error('deliveryAddressZip') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="flex gap-2">
            <button type="button" wire:click="backTo(1)"
                    class="rounded-xl px-4 py-3 text-sm transition"
                    style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 15%, transparent);">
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
             style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
            @foreach ($cartLines as $line)
                <div class="flex items-center justify-between text-sm">
                    <span class="opacity-70">{{ $line['quantity'] }}&times; {{ $line['product']->name }}</span>
                    <span>R$ {{ number_format($line['subtotal'], 2, ',', '.') }}</span>
                </div>
            @endforeach
            <div class="flex items-center justify-between text-sm font-semibold pt-2 border-t" style="border-color: color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                <span>Total</span>
                <span>R$ {{ number_format($cartTotal, 2, ',', '.') }}</span>
            </div>
        </div>

        <div class="rounded-2xl p-4 mb-6" style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
            @if ($fulfillmentMethod === 'entrega')
                <div class="text-sm font-medium mb-1">Entrega</div>
                <div class="text-xs opacity-70">{{ $selectedSlotLabel }}</div>
                <div class="text-xs opacity-70 mt-1">
                    {{ $deliveryAddressLine }}, {{ $deliveryAddressNumber }} &middot; {{ $deliveryAddressNeighborhood }}<br>
                    {{ $deliveryAddressCity }}/{{ $deliveryAddressState }} &middot; {{ $deliveryAddressZip }}
                </div>
            @else
                <div class="text-sm font-medium">Retirada na loja</div>
            @endif
        </div>

        <div class="flex gap-2">
            <button type="button" wire:click="backTo(2)"
                    class="rounded-xl px-4 py-3 text-sm transition"
                    style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 15%, transparent);">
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
                               class="w-full rounded-xl bg-black/20 px-4 py-3.5 text-base text-center tracking-wider placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                               style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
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
                                   class="w-full rounded-xl bg-black/20 px-4 py-3.5 text-base text-center tracking-wider placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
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
                                   class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                            <input type="text" wire:model="identifyLastName" placeholder="Sobrenome"
                                   class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                        </div>
                        @error('identifyName') <p class="text-xs text-red-400 -mt-1.5">{{ $message }}</p> @enderror
                        @error('identifyLastName') <p class="text-xs text-red-400 -mt-1.5">{{ $message }}</p> @enderror

                        <div>
                            <input type="text" inputmode="numeric" x-mask="(99) 99999-9999" wire:model="identifyPhone" placeholder="Seu WhatsApp"
                                   class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                            @error('identifyPhone') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="identifyCpf" placeholder="Seu CPF"
                                   class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-40 focus:outline-none focus:ring-2 transition"
                                   style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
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
