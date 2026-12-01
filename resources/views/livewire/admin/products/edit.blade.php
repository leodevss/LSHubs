<div x-data="{ toast: null }" x-on:saved.window="toast = 'Produto salvo.'; setTimeout(() => toast = null, 2500)">
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.products.index') }}" wire:navigate class="text-neutral-500 hover:text-neutral-700 transition shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <h1 class="text-xl font-semibold tracking-tight truncate min-w-0">{{ $product->name }}</h1>
    </div>

    <form wire:submit="save" class="grid gap-4 lg:grid-cols-2 lg:items-start">
        <div class="rounded-2xl bg-white border border-neutral-200/70 shadow-sm p-5 lg:row-span-3 lg:sticky lg:top-4">
            <div class="flex items-center gap-2.5 mb-4">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M18 22.5H6a2.25 2.25 0 0 1-2.25-2.25V6a2.25 2.25 0 0 1 2.25-2.25h12A2.25 2.25 0 0 1 20.25 6v14.25A2.25 2.25 0 0 1 18 22.5Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 8.25h.008v.008H8.25V8.25Z" />
                    </svg>
                </span>
                <h2 class="text-sm font-semibold">Fotos</h2>
            </div>

            <div class="grid grid-cols-3 gap-3">
                @foreach ([0, 1, 2] as $slot)
                    @php($hasPhoto = $photos[$slot] || ($currentPhotoUrls[$slot] ?? null))
                    <div class="{{ $slot === 0 ? 'col-span-3' : '' }}">
                        <label class="group relative block cursor-pointer overflow-hidden rounded-2xl bg-neutral-50 ring-1 ring-neutral-200 transition hover:ring-emerald-400 {{ $slot === 0 ? 'aspect-[4/3]' : 'aspect-square' }}">
                            @if ($photos[$slot])
                                <img src="{{ $photos[$slot]->temporaryUrl() }}" alt="" class="h-full w-full object-cover">
                            @elseif ($currentPhotoUrls[$slot] ?? null)
                                <img src="{{ $currentPhotoUrls[$slot] }}" alt="" class="h-full w-full object-cover">
                            @else
                                <span class="flex h-full w-full flex-col items-center justify-center gap-1.5 text-neutral-400 group-hover:text-emerald-600 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="{{ $slot === 0 ? 'h-8 w-8' : 'h-6 w-6' }}"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574v9.176c0 1.24 1.01 2.25 2.25 2.25h15c1.24 0 2.25-1.01 2.25-2.25V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" /></svg>
                                    <span class="text-[12px] font-bold">{{ $slot === 0 ? 'Adicionar foto de capa' : 'Adicionar' }}</span>
                                </span>
                            @endif
                            @if ($hasPhoto)
                                <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent px-3 pb-2 pt-6 text-[12px] font-bold text-white opacity-0 group-hover:opacity-100 transition">Trocar foto</span>
                            @endif
                            @if ($slot === 0 && $hasPhoto)
                                <span class="absolute left-2 top-2 rounded-full bg-white/90 px-2 py-0.5 text-[10.5px] font-bold text-neutral-700">Capa</span>
                            @endif
                            <span wire:loading.flex wire:target="photos.{{ $slot }}" class="absolute inset-0 hidden items-center justify-center bg-white/70 text-[12px] font-bold text-emerald-700">Enviando...</span>
                            <input type="file" wire:model="photos.{{ $slot }}" accept="image/png,image/jpeg,image/webp" class="sr-only">
                        </label>
                        @if (! $photos[$slot] && ($currentPhotoUrls[$slot] ?? null))
                            <button type="button" wire:click="removePhoto({{ $slot }})" wire:confirm="Remover essa foto?" class="mt-1.5 text-[11.5px] font-semibold text-neutral-400 hover:text-red-600">Remover</button>
                        @endif
                        @error("photos.{$slot}") <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-neutral-400 mt-3">Toque numa foto pra adicionar ou trocar. A primeira é a capa no catálogo — o sistema reduz o tamanho sozinho pra carregar rápido.</p>
        </div>

        <div class="rounded-2xl bg-white border border-neutral-200/70 shadow-sm p-5">
            <div class="flex items-center gap-2.5 mb-4">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                </span>
                <h2 class="text-sm font-semibold">Informações</h2>
            </div>

            <div class="space-y-3.5">
                <div>
                    <label class="text-xs text-neutral-500 block mb-1.5">Nome</label>
                    <input type="text" wire:model="name"
                           class="w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('name') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="text-xs text-neutral-500 block mb-1.5">Descrição</label>
                    <textarea wire:model="description" rows="3" placeholder="Detalhes que o cliente vê no catálogo (opcional)"
                              class="w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition resize-none"></textarea>
                    @error('description') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="rounded-2xl bg-white border border-neutral-200/70 shadow-sm p-5">
            <div class="flex items-center gap-2.5 mb-4">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5v9m-2.5-6.75c0-1.036 1.12-1.875 2.5-1.875s2.5.84 2.5 1.875c0 1.036-1.12 1.5-2.5 1.5s-2.5.464-2.5 1.5c0 1.036 1.12 1.875 2.5 1.875s2.5-.84 2.5-1.875" />
                    </svg>
                </span>
                <h2 class="text-sm font-semibold">Preço e estoque</h2>
            </div>

            <div class="grid grid-cols-2 gap-3.5">
                <div>
                    <label class="text-xs text-neutral-500 block mb-1.5">Preço (R$)</label>
                    <input type="number" wire:model="price" min="0" step="0.01"
                           class="w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('price') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs text-neutral-500 block mb-1.5">Estoque</label>
                    <input type="number" wire:model="stockQuantity" min="0" step="1"
                           class="w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('stockQuantity') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="rounded-2xl bg-white border border-neutral-200/70 shadow-sm p-5">
            <div class="flex items-center gap-2.5 mb-4">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                </span>
                <h2 class="text-sm font-semibold">Visibilidade</h2>
            </div>

            <div class="space-y-3">
                <label class="flex items-center gap-3 text-sm rounded-xl ring-1 ring-neutral-200 px-3.5 py-3 cursor-pointer hover:bg-neutral-50 transition">
                    <input type="checkbox" wire:model="active" class="rounded">
                    Produto ativo (visível no catálogo)
                </label>

                <label class="flex items-start gap-3 text-sm rounded-xl ring-1 ring-neutral-200 px-3.5 py-3 cursor-pointer hover:bg-neutral-50 transition">
                    <input type="checkbox" wire:model="hidePrice" class="rounded mt-0.5">
                    <span>
                        Ocultar preço
                        <span class="block text-xs text-neutral-400 mt-0.5">Mostra "Sob consulta" no lugar do preço e tira o "Adicionar ao carrinho" -- o cliente só consegue falar no WhatsApp pra saber o valor.</span>
                    </span>
                </label>
            </div>
        </div>

        <div class="flex items-center gap-3 lg:col-start-2">
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-[#188a5e] transition">
                <span wire:loading.remove wire:target="save">Salvar</span>
                <span wire:loading wire:target="save">Salvando...</span>
            </button>
            <button type="button" wire:click="deleteProduct" wire:confirm="Excluir este produto? Isso não pode ser desfeito."
                    class="ml-auto text-xs text-red-600 hover:text-red-800 transition">
                Excluir produto
            </button>
        </div>
    </form>

    <div x-show="toast" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed bottom-24 lg:bottom-6 right-6 z-[60] rounded-xl bg-emerald-400 text-emerald-950 text-sm font-medium px-4 py-2.5 shadow-lg shadow-black/30"
         x-text="toast"></div>
</div>
