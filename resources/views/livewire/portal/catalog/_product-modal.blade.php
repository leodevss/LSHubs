@if ($viewingProduct)
    @php
        $photos = $viewingProduct->photoUrls();
        $qtyInCart = $cart[$viewingProduct->id] ?? 0;
    @endphp
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm" style="background-color: rgba(0,0,0,0.6);"
         wire:click.self="closeProductModal">
        <div class="w-full max-w-sm max-h-[85vh] overflow-y-auto rounded-2xl"
             style="background-color: {{ $theme['background'] }}; color: {{ $theme['foreground'] }}; box-shadow: 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent), 0 20px 60px -15px rgba(0,0,0,0.5);">
            <div class="relative" x-data="{ photoIndex: 0, total: {{ max(count($photos), 1) }} }">
                <div class="aspect-square bg-black/10 flex items-center justify-center overflow-hidden rounded-t-2xl">
                    @forelse ($photos as $index => $url)
                        <img x-show="photoIndex === {{ $index }}" src="{{ $url }}" class="w-full h-full object-cover">
                    @empty
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" class="h-12 w-12 opacity-20">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75 7.5 10.5l4.5 4.5m0 0 3-3 3.75 3.75M4.5 21h15a1.5 1.5 0 0 0 1.5-1.5V4.5A1.5 1.5 0 0 0 19.5 3h-15A1.5 1.5 0 0 0 3 4.5v15A1.5 1.5 0 0 0 4.5 21Z" />
                        </svg>
                    @endforelse
                </div>

                <button type="button" wire:click="closeProductModal"
                        class="absolute top-3 right-3 h-8 w-8 rounded-full flex items-center justify-center backdrop-blur-sm"
                        style="background-color: rgba(0,0,0,0.4); color: white;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>

                @if (count($photos) > 1)
                    <button type="button" x-show="photoIndex > 0" @click="photoIndex--"
                            class="absolute left-2 top-1/2 -translate-y-1/2 h-8 w-8 rounded-full flex items-center justify-center backdrop-blur-sm"
                            style="background-color: rgba(0,0,0,0.4); color: white;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 19.5-7.5-7.5 7.5-7.5" />
                        </svg>
                    </button>
                    <button type="button" x-show="photoIndex < {{ count($photos) - 1 }}" @click="photoIndex++"
                            class="absolute right-2 top-1/2 -translate-y-1/2 h-8 w-8 rounded-full flex items-center justify-center backdrop-blur-sm"
                            style="background-color: rgba(0,0,0,0.4); color: white;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>

                    <div class="absolute bottom-2 inset-x-0 flex items-center justify-center gap-1.5">
                        @foreach ($photos as $index => $url)
                            <button type="button" @click="photoIndex = {{ $index }}"
                                    class="h-1.5 rounded-full transition-all"
                                    :class="photoIndex === {{ $index }} ? 'w-4 bg-white' : 'w-1.5 bg-white/50'"></button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="p-5">
                <div class="text-base font-semibold">{{ $viewingProduct->name }}</div>
                <div class="text-sm opacity-70 mt-0.5">R$ {{ number_format($viewingProduct->price, 2, ',', '.') }}</div>

                @if ($viewingProduct->description)
                    <p class="text-sm opacity-70 mt-3 whitespace-pre-line">{{ $viewingProduct->description }}</p>
                @endif

                <div class="mt-4">
                    @if ($viewingProduct->stock_quantity <= 0)
                        <div class="text-sm opacity-50 text-center py-2">Esgotado</div>
                    @elseif ($qtyInCart > 0)
                        <div class="flex items-center justify-between rounded-xl px-3 py-2.5"
                             style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 6%, transparent);">
                            <button type="button" wire:click="decrementFromCart({{ $viewingProduct->id }})" class="w-8 h-8 flex items-center justify-center opacity-70 hover:opacity-100">−</button>
                            <span class="text-sm font-medium tabular-nums">{{ $qtyInCart }}</span>
                            <button type="button" wire:click="addToCart({{ $viewingProduct->id }})" class="w-8 h-8 flex items-center justify-center opacity-70 hover:opacity-100" @disabled($qtyInCart >= $viewingProduct->stock_quantity)>+</button>
                        </div>
                    @else
                        <button type="button" wire:click="addToCart({{ $viewingProduct->id }})"
                                style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                                class="ardesk-shine w-full rounded-xl py-3 text-sm font-semibold transition hover:brightness-110 active:scale-[0.98]">
                            Adicionar ao carrinho
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
