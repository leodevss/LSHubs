<div x-data="{ confirmingCancelId: null }">
    <div class="mb-6 flex items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Agendamentos</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $groupedAppointments->flatten()->count() }} agendamento(s) confirmado(s).</p>
        </div>
        <a href="{{ route('admin.professionals.index') }}" class="rounded-xl ring-1 ring-white/15 px-4 py-2.5 text-sm hover:bg-white/5 transition shrink-0">
            Profissionais e horários
        </a>
    </div>

    @if ($professionals->count() > 1)
        <div class="mb-5 flex flex-wrap gap-2">
            <button type="button" wire:click="$set('professionalId', null)"
                    @class([
                        'text-sm font-medium px-3.5 py-1.5 rounded-full transition',
                        'bg-white text-slate-900' => ! $professionalId,
                        'ring-1 ring-white/15 text-slate-400 hover:bg-white/5' => $professionalId,
                    ])>
                Todos
            </button>
            @foreach ($professionals as $professional)
                <button type="button" wire:click="$set('professionalId', {{ $professional->id }})"
                        @class([
                            'text-sm font-medium px-3.5 py-1.5 rounded-full transition',
                            'bg-white text-slate-900' => $professionalId === $professional->id,
                            'ring-1 ring-white/15 text-slate-400 hover:bg-white/5' => $professionalId !== $professional->id,
                        ])>
                    {{ $professional->name }}
                </button>
            @endforeach
        </div>
    @endif

    @forelse ($groupedAppointments as $date => $appointments)
        @php
            $day = \Illuminate\Support\Carbon::parse($date);
            $dayLabel = match (true) {
                $day->isToday() => 'Hoje',
                $day->isTomorrow() => 'Amanhã',
                default => ucfirst($day->translatedFormat('l')),
            };
        @endphp
        <div class="mb-6">
            <div class="flex items-baseline gap-2 mb-2.5 px-1">
                <span class="text-sm font-semibold text-slate-200">{{ $dayLabel }}</span>
                <span class="text-xs text-slate-500">{{ $day->format('d/m') }}</span>
            </div>
            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur overflow-hidden">
                @foreach ($appointments as $appointment)
                    <div class="flex items-center gap-4 px-5 py-4 {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                        <div class="w-16 shrink-0">
                            <div class="text-sm font-medium">{{ $appointment->starts_at->format('H:i') }}</div>
                            <div class="text-xs text-slate-500">{{ $appointment->ends_at->format('H:i') }}</div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-medium">{{ $appointment->customer->name }}</div>
                            <div class="text-xs text-slate-500 truncate">
                                {{ $appointment->service?->name ?? 'Serviço não especificado' }}
                                @if ($appointment->professional)
                                    &middot; {{ $appointment->professional->name }}
                                @endif
                            </div>
                            @if ($appointment->notes)
                                <div class="text-xs text-slate-500 truncate">{{ $appointment->notes }}</div>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if ($appointment->service && $appointment->professional)
                                <a href="{{ route('admin.appointments.reschedule', $appointment) }}"
                                   class="text-xs font-medium px-3 py-1.5 rounded-full bg-amber-500/10 text-amber-400 hover:bg-amber-500/20 transition">
                                    Remarcar
                                </a>
                            @endif
                            <button type="button" @click="confirmingCancelId = {{ $appointment->id }}"
                                    class="text-xs font-medium px-3 py-1.5 rounded-full bg-red-500/10 text-red-400 hover:bg-red-500/20 transition">
                                Cancelar
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur px-5 py-10 text-center text-sm text-slate-500">
            Nenhum agendamento confirmado{{ $professionalId ? ' pra esse profissional' : '' }}.
        </div>
    @endforelse

    <div x-show="confirmingCancelId" x-cloak
         class="fixed inset-0 z-40 flex items-center justify-center p-4 backdrop-blur-sm" style="background-color: rgba(0,0,0,0.7);"
         @click.self="confirmingCancelId = null"
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="w-full max-w-xs rounded-2xl bg-[#0f172a] ring-1 ring-white/10 p-6 text-center"
             x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full mb-3 bg-red-500/10 text-red-400">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
            <p class="text-sm font-semibold text-slate-100 mb-5">Cancelar este agendamento?</p>
            <div class="flex gap-2">
                <button type="button" @click="confirmingCancelId = null"
                        class="flex-1 rounded-xl ring-1 ring-white/15 py-2.5 text-sm text-slate-300 hover:bg-white/5 transition">
                    Voltar
                </button>
                <button type="button" @click="$wire.cancel(confirmingCancelId); confirmingCancelId = null"
                        class="flex-1 rounded-xl bg-red-500 text-white font-semibold py-2.5 text-sm hover:brightness-110 transition active:scale-[0.98]">
                    Cancelar agendamento
                </button>
            </div>
        </div>
    </div>
</div>
