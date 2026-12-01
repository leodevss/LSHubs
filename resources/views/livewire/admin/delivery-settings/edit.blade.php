<div x-data="{ toast: null }" x-on:saved.window="toast = 'Configurações salvas.'; setTimeout(() => toast = null, 2500)">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Entrega</h1>
        <p class="text-sm text-slate-500 mt-1">Quando sua loja consegue entregar, e quantos pedidos cabem no mesmo horário.</p>
    </div>

    <form wire:submit="save" class="space-y-4 max-w-lg">
        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <span class="text-sm text-slate-500 block mb-1.5">Duração do horário (min)</span>
                    <input type="number" wire:model="slotDurationMinutes" min="15" step="15" max="480"
                           class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('slotDurationMinutes') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <span class="text-sm text-slate-500 block mb-1.5">Pedidos por horário</span>
                    <input type="number" wire:model="capacityPerSlot" min="1" max="100"
                           class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('capacityPerSlot') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="text-xs text-slate-400">Ex.: 120 minutos e 2 pedidos por horário significa que cada janela de 2h aceita até 2 entregas agendadas.</p>
        </div>

        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-2 space-y-1">
            @foreach ($dayLabels as $day => $label)
                <div class="rounded-xl px-3 py-3 flex items-center gap-3 {{ ! $loop->last ? 'border-b border-slate-200' : '' }}">
                    <label class="flex items-center gap-3 text-sm w-32 shrink-0">
                        <input type="checkbox" wire:model="schedule.{{ $day }}.enabled" class="rounded">
                        {{ $label }}
                    </label>

                    @if ($schedule[$day]['enabled'])
                        <div class="flex items-center gap-2 flex-1">
                            <input type="time" wire:model="schedule.{{ $day }}.open"
                                   class="rounded-lg bg-slate-50 ring-1 ring-slate-200 px-2.5 py-1.5 text-sm">
                            <span class="text-slate-400 text-xs">até</span>
                            <input type="time" wire:model="schedule.{{ $day }}.close"
                                   class="rounded-lg bg-slate-50 ring-1 ring-slate-200 px-2.5 py-1.5 text-sm">
                        </div>
                        @error("schedule.{$day}.close") <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @else
                        <span class="text-xs text-slate-400">Sem entrega</span>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5 space-y-4">
            <div>
                <h2 class="text-sm font-semibold">Taxa de entrega por distância</h2>
                <p class="text-xs text-slate-400 mt-1">Opcional. Sem faixas cadastradas, a entrega continua sem taxa nenhuma. A última faixa vira o raio máximo — pedidos mais longe que isso não conseguem finalizar a entrega.</p>
            </div>

            @if (! empty($feeTiers))
                <div class="space-y-2">
                    @foreach ($feeTiers as $index => $tier)
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-500 shrink-0">Até</span>
                            <input type="number" wire:model="feeTiers.{{ $index }}.upToKm" min="0.1" step="0.1" placeholder="km"
                                   class="w-20 rounded-lg bg-slate-50 ring-1 ring-slate-200 px-2.5 py-1.5 text-sm">
                            <span class="text-xs text-slate-500 shrink-0">km &rarr; R$</span>
                            <input type="number" wire:model="feeTiers.{{ $index }}.fee" min="0" step="0.01" placeholder="0,00"
                                   class="w-24 rounded-lg bg-slate-50 ring-1 ring-slate-200 px-2.5 py-1.5 text-sm">
                            <button type="button" wire:click="removeTier({{ $index }})" class="ml-auto text-slate-500 hover:text-red-600 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        @error("feeTiers.{$index}.upToKm") <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @error("feeTiers.{$index}.fee") <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @endforeach
                </div>
            @endif

            <button type="button" wire:click="addTier" class="text-xs text-emerald-700 hover:text-emerald-900 transition">
                + Adicionar faixa
            </button>
        </div>

        <button type="submit" class="rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm hover:bg-[#188a5e] transition">
            Salvar
        </button>
    </form>

    <div x-show="toast" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed bottom-24 lg:bottom-6 right-6 z-[60] rounded-xl bg-emerald-400 text-emerald-950 text-sm font-medium px-4 py-2.5 shadow-lg shadow-black/30"
         x-text="toast"></div>
</div>
