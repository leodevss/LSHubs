<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Minha Agenda</h1>
        <p class="text-sm text-slate-500 mt-1">{{ $appointments->count() }} agendamento(s) confirmado(s).</p>
    </div>

    <div class="flex items-center justify-between gap-3 mb-5 rounded-2xl bg-white ring-1 ring-slate-200 p-3">
        <button type="button" wire:click="previousDay" class="p-2 rounded-xl hover:bg-slate-50 transition text-slate-500">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
        </button>

        <button type="button" wire:click="goToToday" class="text-center">
            <div class="text-sm font-semibold">
                @if ($carbonDate->isToday())
                    Hoje
                @elseif ($carbonDate->isTomorrow())
                    Amanhã
                @elseif ($carbonDate->isYesterday())
                    Ontem
                @else
                    {{ ucfirst($carbonDate->translatedFormat('l')) }}
                @endif
            </div>
            <div class="text-xs text-slate-500">{{ $carbonDate->translatedFormat('d \d\e M') }}</div>
        </button>

        <button type="button" wire:click="nextDay" class="p-2 rounded-xl hover:bg-slate-50 transition text-slate-500">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
            </svg>
        </button>
    </div>

    @forelse ($appointments as $appointment)
        <div class="rounded-2xl bg-white ring-1 ring-slate-200 overflow-hidden mb-3">
            <div class="flex items-center gap-4 px-5 py-4">
                <div class="w-16 shrink-0">
                    <div class="text-sm font-medium">{{ $appointment->starts_at->format('H:i') }}</div>
                    <div class="text-xs text-slate-500">{{ $appointment->ends_at->format('H:i') }}</div>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-medium">{{ $appointment->customer->name }}</div>
                    <div class="text-xs text-slate-500 truncate">{{ $appointment->service?->name ?? 'Serviço não especificado' }}</div>
                </div>
            </div>
        </div>
    @empty
        <div class="rounded-2xl bg-white ring-1 ring-slate-200 px-5 py-10 text-center text-sm text-slate-500">
            Nenhum agendamento pra este dia.
        </div>
    @endforelse
</div>
