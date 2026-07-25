<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Módulos</h1>
        <p class="text-sm text-slate-500 mt-1">Escolha o que aparece na área do seu cliente. Pode mudar quando quiser.</p>
    </div>

    <form wire:submit="save" class="space-y-4 max-w-lg">
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-2 space-y-1">
            @foreach ($this->moduleCatalog() as $key => $module)
                <label class="flex items-center gap-3 rounded-xl px-3 py-3.5 cursor-pointer {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                    <input type="checkbox" wire:model="enabled.{{ $key }}" class="rounded shrink-0">
                    <span class="flex-1 min-w-0">
                        <span class="flex items-center justify-between gap-2">
                            <span class="text-sm font-medium">{{ $module['label'] }}</span>
                            @if ($module['price'] > 0)
                                <span class="text-xs text-slate-500 shrink-0">+R$ {{ number_format($module['price'], 2, ',', '.') }}/mês</span>
                            @else
                                <span class="text-xs text-slate-500 shrink-0">Incluso</span>
                            @endif
                        </span>
                        <span class="block text-xs text-slate-500 mt-0.5">{{ $module['description'] }}</span>
                    </span>
                </label>
            @endforeach
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5 flex items-center justify-between">
            <span class="text-sm text-slate-400">Plano mensal com essa seleção</span>
            <span class="text-lg font-semibold">R$ {{ number_format($this->totalPrice(), 2, ',', '.') }}<span class="text-sm text-slate-500 font-normal">/mês</span></span>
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
</div>
