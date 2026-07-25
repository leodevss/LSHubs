<div x-data="{ toast: null }" x-on:saved.window="toast = 'Produto salvo.'; setTimeout(() => toast = null, 2500)">
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.products.index') }}" wire:navigate class="text-slate-500 hover:text-slate-300 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <h1 class="text-xl font-semibold tracking-tight">{{ $product->name }}</h1>
    </div>

    <form wire:submit="save" class="max-w-lg rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5 space-y-4">
        <div>
            <span class="text-sm text-slate-400 block mb-2">Fotos do produto (até 3)</span>
            <div class="grid grid-cols-3 gap-3">
                @foreach ([0, 1, 2] as $slot)
                    <div>
                        <div class="aspect-square rounded-xl overflow-hidden bg-black/30 ring-1 ring-white/10 relative">
                            @if ($photos[$slot])
                                <img src="{{ $photos[$slot]->temporaryUrl() }}" class="w-full h-full object-cover">
                            @elseif ($currentPhotoUrls[$slot] ?? null)
                                <img src="{{ $currentPhotoUrls[$slot] }}" class="w-full h-full object-cover">
                                <button type="button" wire:click="removePhoto({{ $slot }})" wire:confirm="Remover essa foto?"
                                        class="absolute top-1 right-1 h-6 w-6 rounded-full bg-black/60 text-red-400 flex items-center justify-center text-xs hover:bg-black/80 transition">✕</button>
                            @else
                                <div class="w-full h-full flex items-center justify-center text-slate-600 text-xs">Sem foto</div>
                            @endif
                        </div>
                        <input type="file" wire:model="photos.{{ $slot }}" accept="image/png,image/jpeg,image/webp"
                               class="w-full mt-1.5 text-[11px] text-slate-400 file:mr-2 file:rounded-lg file:border-0 file:bg-white/10 file:px-2 file:py-1 file:text-[11px] file:text-slate-200">
                        <div wire:loading wire:target="photos.{{ $slot }}" class="text-[11px] text-slate-500 mt-1">Enviando...</div>
                        @error("photos.{$slot}") <p class="text-[11px] text-red-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-slate-600 mt-2">JPG, PNG ou WEBP, até 8MB cada. A primeira é a foto de capa no catálogo.</p>
        </div>

        <div class="pt-2 border-t border-white/5">
            <label class="text-sm text-slate-400 block mb-1.5">Nome</label>
            <input type="text" wire:model="name"
                   class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
            @error('name') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-sm text-slate-400 block mb-1.5">Descrição</label>
            <textarea wire:model="description" rows="3" placeholder="Detalhes que o cliente vê no catálogo (opcional)"
                      class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition resize-none"></textarea>
            @error('description') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="text-sm text-slate-400 block mb-1.5">Preço (R$)</label>
                <input type="number" wire:model="price" min="0" step="0.01"
                       class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                @error('price') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-sm text-slate-400 block mb-1.5">Estoque</label>
                <input type="number" wire:model="stockQuantity" min="0" step="1"
                       class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                @error('stockQuantity') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
            </div>
        </div>

        <label class="flex items-center gap-3 text-sm pt-1">
            <input type="checkbox" wire:model="active" class="rounded">
            Produto ativo (visível no catálogo)
        </label>

        <div class="flex items-center gap-3 pt-1">
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-white transition">
                <span wire:loading.remove wire:target="save">Salvar</span>
                <span wire:loading wire:target="save">Salvando...</span>
            </button>
            <button type="button" wire:click="deleteProduct" wire:confirm="Excluir este produto? Isso não pode ser desfeito."
                    class="ml-auto text-xs text-red-400 hover:text-red-300 transition">
                Excluir produto
            </button>
        </div>
    </form>

    <div x-show="toast" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed bottom-6 right-6 z-[60] rounded-xl bg-emerald-400 text-emerald-950 text-sm font-medium px-4 py-2.5 shadow-lg shadow-black/30"
         x-text="toast"></div>
</div>
