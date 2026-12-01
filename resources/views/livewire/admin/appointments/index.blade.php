@php
    $periods = ['hoje' => 'Hoje', 'amanha' => 'Amanhã', 'semana' => 'Esta semana', 'proximos' => 'Próximos', 'anteriores' => 'Anteriores'];
    $palette = ['#10b981', '#0ea5e9', '#6366f1', '#ec4899', '#f59e0b', '#14b8a6', '#8b5cf6', '#ef4444'];
@endphp
<div x-data="{ confirmingCancelId: null }">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-[26px] font-extrabold tracking-tight text-neutral-900">Agendamentos</h1>
            <p class="text-sm text-neutral-500 mt-1">{{ ucfirst(now()->locale('pt_BR')->isoFormat('dddd, D [de] MMMM')) }} · {{ $counts['hoje'] }} {{ $counts['hoje'] === 1 ? 'horário hoje' : 'horários hoje' }}.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.appointments.pdf', $professionalId ? ['professionalId' => $professionalId] : []) }}" target="_blank"
               class="inline-flex items-center gap-1.5 rounded-xl bg-white ring-1 ring-neutral-200 px-3.5 py-2.5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 transition">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" /></svg>
                Imprimir agenda
            </a>
            <a href="{{ route('admin.appointments.create') }}" wire:navigate
               class="inline-flex items-center gap-1.5 rounded-xl bg-[#1f9e6b] text-white font-bold px-4 py-2.5 text-sm shadow-sm shadow-emerald-900/10 hover:bg-[#188a5e] transition">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                Novo agendamento
            </a>
        </div>
    </div>

    <div class="sticky top-0 lg:top-2 z-20 -mx-1 px-1 py-2 mb-5 bg-[#f7f8fb]/90 backdrop-blur space-y-3">
        <div class="flex gap-2 overflow-x-auto" style="scrollbar-width: none;">
            @foreach ($periods as $key => $label)
                <button type="button" wire:click="$set('period', '{{ $key }}')"
                        @class(['shrink-0 inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[13px] font-semibold transition',
                                'bg-neutral-900 text-white' => $period === $key,
                                'bg-white ring-1 ring-neutral-200 text-neutral-600 hover:text-neutral-900' => $period !== $key])>
                    {{ $label }}
                    <span @class(['rounded-full px-1.5 text-[11px]', 'bg-white/20' => $period === $key, 'bg-neutral-100 text-neutral-500' => $period !== $key])>{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>
        @if ($professionals->count() > 1)
            <div class="flex gap-2 overflow-x-auto" style="scrollbar-width: none;">
                <button type="button" wire:click="$set('professionalId', null)"
                        @class(['shrink-0 rounded-full px-3 py-1 text-[12.5px] font-semibold transition', 'bg-emerald-600 text-white' => ! $professionalId, 'text-neutral-500 hover:text-neutral-900' => $professionalId])>
                    Todos os profissionais
                </button>
                @foreach ($professionals as $professional)
                    <button type="button" wire:click="$set('professionalId', {{ $professional->id }})"
                            @class(['shrink-0 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[12.5px] font-semibold transition', 'bg-emerald-600 text-white' => $professionalId === $professional->id, 'text-neutral-500 hover:text-neutral-900' => $professionalId !== $professional->id])>
                        <span class="h-2 w-2 rounded-full" style="background-color: {{ $palette[$professional->id % count($palette)] }};"></span>
                        {{ $professional->name }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <div wire:loading.class="opacity-60" wire:target="period,professionalId,cancel" class="transition-opacity space-y-6">
        @forelse ($groupedAppointments as $date => $appointments)
            @php
                $day = \Illuminate\Support\Carbon::parse($date)->locale('pt_BR');
                $dayLabel = match (true) {
                    $day->isToday() => 'Hoje',
                    $day->isTomorrow() => 'Amanhã',
                    $day->isYesterday() => 'Ontem',
                    default => ucfirst($day->isoFormat('dddd')),
                };
            @endphp
            <section wire:key="day-{{ $date }}">
                <div class="mb-2.5 flex items-center gap-3 px-1">
                    <span class="text-[15px] font-extrabold text-neutral-900">{{ $dayLabel }}</span>
                    <span class="text-[13px] font-medium text-neutral-400">{{ $day->isoFormat('D [de] MMMM') }}</span>
                    <span class="h-px flex-1 bg-neutral-200"></span>
                    <span class="text-[12px] font-semibold text-neutral-400">{{ $appointments->count() }} {{ $appointments->count() === 1 ? 'horário' : 'horários' }}</span>
                </div>
                <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 overflow-hidden divide-y divide-neutral-100 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)]">
                    @foreach ($appointments as $appointment)
                        @php($color = $appointment->professional ? $palette[$appointment->professional->id % count($palette)] : '#94a3b8')
                        @php($wa = preg_replace('/\D/', '', (string) $appointment->customer?->phone))
                        @php($past = $appointment->ends_at->isPast())
                        <div class="flex items-center gap-4 px-4 sm:px-5 py-3.5 {{ $past ? 'opacity-60' : '' }}">
                            <div class="w-14 shrink-0 text-center">
                                <div class="text-[16px] font-extrabold tabular-nums text-neutral-900">{{ $appointment->starts_at->format('H:i') }}</div>
                                <div class="text-[11px] font-medium text-neutral-400 tabular-nums">até {{ $appointment->ends_at->format('H:i') }}</div>
                            </div>
                            <span class="h-10 w-1 shrink-0 rounded-full" style="background-color: {{ $color }};"></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="truncate text-[14.5px] font-bold text-neutral-900">{{ $appointment->customer?->name ?? 'Cliente' }}</span>
                                    @if ($appointment->customer_confirmed_at)
                                        <span class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[10.5px] font-bold text-emerald-700" title="Confirmou pelo lembrete do WhatsApp">Confirmou</span>
                                    @elseif ($appointment->reminder_sent_at)
                                        <span class="shrink-0 rounded-full bg-neutral-100 px-2 py-0.5 text-[10.5px] font-bold text-neutral-500" title="Lembrete enviado, sem resposta ainda">Lembrete enviado</span>
                                    @endif
                                </div>
                                <div class="truncate text-[12.5px] text-neutral-500">
                                    {{ $appointment->service?->name ?? 'Serviço não especificado' }}@if ($appointment->professional) · {{ $appointment->professional->name }}@endif
                                </div>
                                @if ($appointment->notes)
                                    <div class="truncate text-[12px] text-neutral-400">{{ $appointment->notes }}</div>
                                @endif
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                @if ($wa)
                                    <a href="https://wa.me/{{ strlen($wa) <= 11 ? '55'.$wa : $wa }}" target="_blank" rel="noopener" aria-label="WhatsApp do cliente"
                                       class="flex h-9 w-9 items-center justify-center rounded-full text-[#25D366] hover:bg-emerald-50 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M12.04 2c-5.46 0-9.9 4.44-9.9 9.9 0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.87 9.87 0 0 0 4.75 1.21h.01c5.46 0 9.9-4.44 9.9-9.9 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm5.78 14.13c-.24.68-1.4 1.32-1.93 1.37-.5.05-.98.24-3.34-.7-2.85-1.14-4.62-4.07-4.76-4.26-.14-.19-1.14-1.51-1.14-2.88 0-1.37.72-2.04.97-2.32.25-.28.55-.35.73-.35.19 0 .37 0 .53.01.17.01.4-.06.62.48.24.58.81 2 .88 2.14.07.14.12.31.02.5-.1.19-.15.31-.29.48-.14.17-.3.37-.43.5-.14.14-.29.29-.13.57.17.28.75 1.24 1.61 2.01 1.11 1 2.04 1.31 2.32 1.45.28.14.44.12.6-.07.17-.19.71-.83.9-1.11.19-.29.38-.24.63-.14.26.1 1.65.78 1.93.92.28.14.47.21.53.33.07.12.07.68-.17 1.36Z" /></svg>
                                    </a>
                                @endif
                                @unless ($past)
                                    <div class="relative" x-data="{ menu: false }" @click.outside="menu = false">
                                        <button type="button" @click="menu = !menu" aria-label="Mais ações" class="flex h-9 w-9 items-center justify-center rounded-full text-neutral-400 hover:bg-neutral-100 hover:text-neutral-900 transition">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4"><circle cx="5" cy="12" r="1.8" /><circle cx="12" cy="12" r="1.8" /><circle cx="19" cy="12" r="1.8" /></svg>
                                        </button>
                                        <div x-show="menu" x-cloak x-transition class="absolute right-0 top-10 z-10 w-40 rounded-xl bg-white ring-1 ring-neutral-200 shadow-xl py-1 text-sm">
                                            @if ($appointment->service && $appointment->professional)
                                                <a href="{{ route('admin.appointments.reschedule', $appointment) }}" wire:navigate class="block px-3.5 py-2 font-medium text-neutral-700 hover:bg-neutral-50">Remarcar</a>
                                            @endif
                                            <button type="button" @click="menu = false; confirmingCancelId = {{ $appointment->id }}" class="w-full text-left px-3.5 py-2 font-medium text-red-600 hover:bg-red-50">Cancelar</button>
                                        </div>
                                    </div>
                                @endunless
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 text-center py-14 px-6">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="h-7 w-7"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0V11.25a2.25 2.25 0 0 1 2.25-2.25h13.5a2.25 2.25 0 0 1 2.25 2.25v7.5" /></svg>
                </span>
                <p class="text-sm font-bold text-neutral-800">Nenhum agendamento confirmado{{ $professionalId ? ' pra esse profissional' : '' }} {{ ['hoje' => 'hoje', 'amanha' => 'amanhã', 'semana' => 'nesta semana', 'proximos' => 'daqui pra frente', 'anteriores' => 'no passado'][$period] }}.</p>
                <p class="mt-1 text-sm text-neutral-500">Seus clientes marcam sozinhos pelo Hub — ou você cria um agora.</p>
            </div>
        @endforelse
    </div>

    <div x-show="confirmingCancelId" x-cloak
         class="fixed inset-0 z-40 flex items-center justify-center p-4 backdrop-blur-sm bg-black/60"
         @click.self="confirmingCancelId = null"
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="w-full max-w-xs rounded-3xl bg-white p-6 text-center shadow-2xl">
            <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
            </span>
            <p class="mb-5 text-[15px] font-bold text-neutral-900">Cancelar este agendamento?</p>
            <div class="flex gap-2">
                <button type="button" @click="confirmingCancelId = null" class="flex-1 rounded-xl ring-1 ring-neutral-200 py-2.5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 transition">Voltar</button>
                <button type="button" @click="$wire.cancel(confirmingCancelId); confirmingCancelId = null" class="flex-1 rounded-xl bg-red-600 py-2.5 text-sm font-bold text-white hover:bg-red-700 transition">Cancelar</button>
            </div>
        </div>
    </div>
</div>
