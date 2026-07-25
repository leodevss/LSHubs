<div x-data="{ confirmingSlot: null }">
    <div class="mb-6">
        <a href="{{ route('admin.appointments.index') }}" class="text-sm text-slate-500 hover:text-slate-300 transition">&larr; Agendamentos</a>
        <h1 class="text-2xl font-semibold tracking-tight mt-2">Remarcar agendamento</h1>
        <p class="text-sm text-slate-500 mt-1">O cliente recebe um aviso automático no WhatsApp com o novo horário.</p>
    </div>

    <div class="max-w-lg space-y-4">
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <div class="text-xs text-slate-500 uppercase tracking-wide font-medium mb-1">
                {{ $rescheduledLabel ? 'Horário anterior' : 'Atualmente marcado para' }}
            </div>
            <div class="text-sm font-semibold {{ $rescheduledLabel ? 'line-through text-slate-500' : '' }}">
                {{ $appointment->starts_at->translatedFormat('d \d\e M') }} às {{ $appointment->starts_at->format('H:i') }}
            </div>
            <div class="text-xs text-slate-500 mt-1">
                {{ $appointment->customer->name }} &middot; {{ $appointment->service?->name ?? 'Serviço não especificado' }} &middot; {{ $appointment->professional?->name }}
            </div>
        </div>

        @if ($rescheduledLabel)
            <div class="rounded-2xl p-5 flex items-center gap-3" style="background-color: color-mix(in srgb, #34d399 12%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, #34d399 30%, transparent);">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-emerald-400">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </span>
                <div>
                    <div class="text-sm font-semibold text-emerald-400">Remarcado para {{ $rescheduledLabel }}</div>
                    <div class="text-xs text-emerald-400/80 mt-0.5">Cliente avisado por WhatsApp.</div>
                </div>
            </div>
        @else
            @error('slot') <p class="text-sm text-red-400">{{ $message }}</p> @enderror

            @if (empty($slotsByDate))
                <p class="text-sm text-slate-500">Nenhum outro horário disponível nos próximos dias com esse profissional.</p>
            @else
                <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
                    <div class="relative" x-data="{
                            atEnd: false,
                            checkEnd() { this.atEnd = $refs.dayScroller.scrollLeft + $refs.dayScroller.clientWidth >= $refs.dayScroller.scrollWidth - 4; },
                            scrollNext() { $refs.dayScroller.scrollBy({ left: 200, behavior: 'smooth' }); }
                         }" x-init="checkEnd()">
                    <div x-ref="dayScroller" @scroll="checkEnd()" class="flex gap-2 overflow-x-auto pb-1" style="scrollbar-width: none;">
                        @php($previousMonth = null)
                        @foreach (array_keys($slotsByDate) as $date)
                            @php($carbonDate = \Illuminate\Support\Carbon::parse($date))
                            @if ($previousMonth !== null && $carbonDate->month !== $previousMonth)
                                <div class="shrink-0 flex flex-col items-center justify-center gap-1 px-1" wire:key="month-divider-{{ $date }}">
                                    <span class="text-[9px] uppercase tracking-wide font-medium text-slate-600">{{ $carbonDate->translatedFormat('M') }}</span>
                                    <div class="w-px h-6 bg-white/10"></div>
                                </div>
                            @endif
                            @php($previousMonth = $carbonDate->month)
                            <button type="button" wire:click="selectDate('{{ $date }}')" wire:key="date-{{ $date }}"
                                    @class([
                                        'shrink-0 flex flex-col items-center justify-center rounded-xl w-14 py-2 transition',
                                        'bg-slate-100 text-slate-950' => $date === $selectedDate,
                                        'ring-1 ring-white/10 text-slate-400' => $date !== $selectedDate,
                                    ])>
                                <span class="text-[10px] uppercase tracking-wide font-medium">{{ $carbonDate->translatedFormat('D') }}</span>
                                <span class="text-base font-semibold leading-tight mt-0.5">{{ $carbonDate->format('d') }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="pointer-events-none absolute right-0 top-0 bottom-1 w-10 transition-opacity duration-200"
                         x-show="!atEnd" x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
                         style="background: linear-gradient(to right, transparent, #0a0e1a);"></div>
                    <button type="button" x-show="!atEnd" x-cloak @click="scrollNext()"
                            class="absolute right-0 top-1/2 -translate-y-1/2 flex h-7 w-7 items-center justify-center rounded-full bg-white/10 text-slate-300 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>
                    </div>

                    @if (! empty($periodsForSelectedDate))
                        <div class="mt-4 space-y-3">
                            @foreach ($periodsForSelectedDate as $periodLabel => $periodSlots)
                                <div wire:key="period-{{ $periodLabel }}">
                                    <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 mb-1.5">{{ $periodLabel }}</h3>
                                    <div class="grid grid-cols-4 gap-2">
                                        @foreach ($periodSlots as $slot)
                                            <button type="button" wire:key="slot-{{ $slot['starts_at']->format('Hi') }}"
                                                    @click="confirmingSlot = { value: '{{ $slot['starts_at']->toDateTimeString() }}', label: '{{ $slot['starts_at']->translatedFormat('d/m') }} às {{ $slot['starts_at']->format('H:i') }}' }"
                                                    class="rounded-lg bg-slate-100 text-slate-950 px-2 py-2 text-sm font-medium hover:bg-white transition active:scale-[0.97]">
                                                {{ $slot['starts_at']->format('H:i') }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        @endif
    </div>

    {{-- "Tem certeza?" modal -- replaces the native browser confirm() dialog. --}}
    <div x-show="confirmingSlot" x-cloak
         class="fixed inset-0 z-40 flex items-center justify-center p-4 backdrop-blur-sm" style="background-color: rgba(0,0,0,0.7);"
         @click.self="confirmingSlot = null"
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="w-full max-w-xs rounded-2xl bg-[#0f172a] ring-1 ring-white/10 p-6 text-center"
             x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full mb-3 bg-amber-500/10 text-amber-400">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0V11.25a2.25 2.25 0 0 1 2.25-2.25h13.5a2.25 2.25 0 0 1 2.25 2.25v7.5" />
                </svg>
            </span>
            <p class="text-sm font-semibold text-slate-100 mb-1">Remarcar para este horário?</p>
            <p class="text-sm text-slate-400 mb-1" x-text="confirmingSlot?.label"></p>
            <p class="text-xs text-slate-500 mb-5">O cliente recebe um aviso automático no WhatsApp.</p>
            <div class="flex gap-2">
                <button type="button" @click="confirmingSlot = null"
                        class="flex-1 rounded-xl ring-1 ring-white/15 py-2.5 text-sm text-slate-300 hover:bg-white/5 transition">
                    Cancelar
                </button>
                <button type="button" @click="$wire.confirmReschedule(confirmingSlot.value); confirmingSlot = null"
                        class="flex-1 rounded-xl bg-slate-100 text-slate-950 font-semibold py-2.5 text-sm hover:bg-white transition active:scale-[0.98]">
                    Remarcar
                </button>
            </div>
        </div>
    </div>
</div>
