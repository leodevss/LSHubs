<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Serviços</h1>
        <p class="text-sm text-slate-500 mt-1">O que o cliente escolhe antes de marcar um horário.</p>
    </div>

    <form wire:submit="save" class="space-y-4 max-w-lg">
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-2 space-y-1">
            @forelse ($services as $index => $service)
                <div class="rounded-xl px-3 py-3 space-y-2 {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                    <div class="flex items-center gap-3">
                        <input type="checkbox" wire:model="services.{{ $index }}.active" class="rounded shrink-0" title="Ativo">
                        <input type="text" wire:model="services.{{ $index }}.name" placeholder="Nome do serviço"
                               class="flex-1 min-w-0 rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-sm">
                        <div class="flex items-center gap-1 shrink-0">
                            <input type="number" wire:model="services.{{ $index }}.duration_minutes" min="5" step="5"
                                   class="w-16 rounded-lg bg-black/20 ring-1 ring-white/10 px-2 py-1.5 text-sm text-center">
                            <span class="text-xs text-slate-500">min</span>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <span class="text-xs text-slate-500">R$</span>
                            <input type="number" wire:model="services.{{ $index }}.price" min="0" step="0.01" placeholder="—"
                                   class="w-20 rounded-lg bg-black/20 ring-1 ring-white/10 px-2 py-1.5 text-sm text-center">
                        </div>
                        <button type="button" wire:click="deleteService({{ $service['id'] }})" wire:confirm="Excluir esse serviço?"
                                class="shrink-0 rounded-lg ring-1 ring-red-900/50 text-red-400 px-2 py-1 text-xs hover:bg-red-500/10 transition">✕</button>
                    </div>
                    <div class="pl-7">
                        <input type="text" wire:model="services.{{ $index }}.description" placeholder="Descrição breve (opcional) — o cliente vê ao escolher o serviço"
                               class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-xs text-slate-300">
                    </div>
                </div>
            @empty
                <p class="text-center text-sm text-slate-500 py-8">Nenhum serviço cadastrado ainda.</p>
            @endforelse
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-white transition">
                <span wire:loading.remove wire:target="save">Salvar</span>
                <span wire:loading wire:target="save">Salvando...</span>
            </button>
            <span x-data="{ shown: false }" x-on:saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm text-emerald-400">Salvo!</span>
        </div>
    </form>

    <div class="max-w-lg mt-6 rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
        <h2 class="text-sm font-semibold mb-3">Adicionar serviço</h2>
        <div class="space-y-3">
            <div>
                <input type="text" wire:model="newName" placeholder="Nome (ex: Corte de cabelo)"
                       class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                @error('newName') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <input type="text" wire:model="newDescription" placeholder="Descrição breve (opcional)"
                       class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                @error('newDescription') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <input type="number" wire:model="newDuration" min="5" step="5" placeholder="Duração (min)"
                           class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('newDuration') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <input type="number" wire:model="newPrice" min="0" step="0.01" placeholder="Preço (opcional)"
                           class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('newPrice') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <button type="button" wire:click="addService" class="rounded-xl ring-1 ring-white/15 px-4 py-2.5 text-sm hover:bg-white/5 transition">
                + Adicionar serviço
            </button>
        </div>
    </div>
</div>
