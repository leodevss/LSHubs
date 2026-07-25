<div x-data="{ modalOpen: false }">
    <div class="mb-6 flex items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Produtos</h1>
            <p class="text-sm text-slate-500 mt-1">O catálogo que o cliente vê e compra pelo Hub Digital.</p>
        </div>
        <button type="button" @click="modalOpen = true"
                class="shrink-0 rounded-xl bg-slate-100 text-slate-950 font-medium px-4 py-2.5 text-sm hover:bg-white transition">
            + Novo produto
        </button>
    </div>

    <div class="max-w-lg">
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-2 space-y-1">
            @forelse ($products as $product)
                <div class="rounded-xl px-3 py-3 flex items-center gap-3 {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                    @if ($product->photoUrl())
                        <img src="{{ $product->photoUrl() }}" class="h-10 w-10 rounded-lg object-cover ring-1 ring-white/10 shrink-0">
                    @else
                        <div class="h-10 w-10 rounded-lg bg-black/30 ring-1 ring-white/10 flex items-center justify-center text-xs text-slate-500 shrink-0">
                            {{ mb_substr($product->name, 0, 1) }}
                        </div>
                    @endif
                    <a href="{{ route('admin.products.edit', $product) }}" wire:navigate class="flex-1 min-w-0">
                        <div class="text-sm font-medium truncate hover:underline">{{ $product->name }}</div>
                        <div class="text-xs text-slate-500">
                            R$ {{ number_format($product->price, 2, ',', '.') }}
                            &middot;
                            <span class="{{ $product->stock_quantity > 0 ? '' : 'text-red-400' }}">
                                {{ $product->stock_quantity > 0 ? $product->stock_quantity . ' em estoque' : 'Esgotado' }}
                            </span>
                        </div>
                    </a>
                    <div class="hidden sm:flex gap-1 shrink-0">
                        <button type="button" wire:click="moveUp({{ $product->id }})" aria-label="Mover pra cima"
                                class="rounded-lg ring-1 ring-white/10 p-1.5 hover:bg-white/5 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                            </svg>
                        </button>
                        <button type="button" wire:click="moveDown({{ $product->id }})" aria-label="Mover pra baixo"
                                class="rounded-lg ring-1 ring-white/10 p-1.5 hover:bg-white/5 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>
                    </div>
                    <button type="button" wire:click="toggleActive({{ $product->id }})"
                            @class([
                                'text-xs font-medium px-2.5 py-1 rounded-full shrink-0 transition',
                                'bg-emerald-500/10 text-emerald-400' => $product->active,
                                'bg-white/5 text-slate-500' => ! $product->active,
                            ])>
                        {{ $product->active ? 'Ativo' : 'Inativo' }}
                    </button>
                    <button type="button" wire:click="deleteProduct({{ $product->id }})" wire:confirm="Excluir esse produto?"
                            aria-label="Excluir produto"
                            class="shrink-0 rounded-lg ring-1 ring-red-900/50 text-red-400 p-1.5 hover:bg-red-500/10 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                        </svg>
                    </button>
                </div>
            @empty
                <div class="text-center py-10">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" class="h-9 w-9 mx-auto text-slate-700 mb-2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75 7.5 10.5l4.5 4.5m0 0 3-3 3.75 3.75M4.5 21h15a1.5 1.5 0 0 0 1.5-1.5V4.5A1.5 1.5 0 0 0 19.5 3h-15A1.5 1.5 0 0 0 3 4.5v15A1.5 1.5 0 0 0 4.5 21Z" />
                    </svg>
                    <p class="text-sm text-slate-500">Nenhum produto cadastrado ainda.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Modal: cadastro rápido de produto --}}
    <div x-show="modalOpen" x-cloak
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm bg-black/60"
         @click.self="modalOpen = false" @keydown.escape.window="modalOpen = false">
        <div class="w-full max-w-md rounded-2xl bg-[#0b0f1a] ring-1 ring-white/10 shadow-2xl">
            <div class="flex items-center justify-between px-5 py-4 border-b border-white/5">
                <h2 class="text-sm font-semibold">Novo produto</h2>
                <button type="button" @click="modalOpen = false" class="p-1 -m-1 text-slate-500 hover:text-white transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="p-5">
                <form wire:submit="addProduct" class="space-y-3">
                    <div>
                        <input type="text" wire:model="newName" placeholder="Nome (ex: Óleo de argan 100ml)" autofocus
                               class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                        @error('newName') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <input type="number" wire:model="newPrice" min="0" step="0.01" placeholder="Preço"
                                   class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('newPrice') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input type="number" wire:model="newStock" min="0" step="1" placeholder="Estoque"
                                   class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                            @error('newStock') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="text-xs text-slate-600">Você adiciona fotos e descrição na tela seguinte.</p>
                    <button type="submit" wire:loading.attr="disabled"
                            class="w-full rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm hover:bg-white transition disabled:opacity-50">
                        Criar produto
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
