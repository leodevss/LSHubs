<div>
    <div class="mb-8">
        <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>
        <p class="text-sm text-slate-500 mt-1">Visão geral do seu negócio.</p>
    </div>

    @if ($showChecklist)
        @php($doneCount = collect($checklist)->filter(fn ($s) => $s['done'])->count())
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5 mb-6">
            <div class="flex items-start justify-between gap-4 mb-1">
                <div>
                    <h2 class="text-sm font-semibold">Primeiros passos</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Configure seu LSHubs em poucos minutos. {{ $doneCount }} de {{ count($checklist) }} concluídos.</p>
                </div>
                <button type="button" wire:click="hideChecklist" title="Ocultar"
                        class="shrink-0 text-slate-500 hover:text-slate-300 transition rounded-lg p-1">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="h-1.5 rounded-full bg-white/5 mt-3 mb-4 overflow-hidden">
                <div class="h-full rounded-full bg-emerald-400 transition-all duration-500" style="width: {{ count($checklist) > 0 ? round($doneCount / count($checklist) * 100) : 0 }}%"></div>
            </div>

            <div class="space-y-1">
                @foreach ($checklist as $index => $step)
                    <a href="{{ route($step['route']) }}"
                       class="flex items-center gap-3 rounded-xl px-3 py-3 -mx-3 transition hover:bg-white/[0.03] {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                        <span @class([
                            'flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                            'bg-emerald-400/15 text-emerald-400' => $step['done'],
                            'bg-white/5 text-slate-500' => ! $step['done'],
                        ])>
                            @if ($step['done'])
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                            @else
                                {{ $index + 1 }}
                            @endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span @class(['text-sm font-medium block', 'text-slate-500 line-through decoration-slate-600' => $step['done']])>{{ $step['label'] }}</span>
                            <span class="text-xs text-slate-500 block mt-0.5">{{ $step['description'] }}</span>
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 text-slate-600 shrink-0">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 p-5 backdrop-blur">
            <div class="flex items-center justify-between">
                <span class="text-sm text-slate-400">Clientes</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-sky-500/10 text-sky-400">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.63M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                </span>
            </div>
            <div class="text-3xl font-semibold mt-4">{{ $customersCount }}</div>
        </div>

        @if ($appointmentsToday !== null)
            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 p-5 backdrop-blur">
                <div class="flex items-center justify-between">
                    <span class="text-sm text-slate-400">Agendamentos hoje</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-500/10 text-emerald-400">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0V11.25a2.25 2.25 0 0 1 2.25-2.25h13.5a2.25 2.25 0 0 1 2.25 2.25v7.5" />
                        </svg>
                    </span>
                </div>
                <div class="text-3xl font-semibold mt-4">{{ $appointmentsToday }}</div>
            </div>
        @endif

        @if ($openServiceOrders !== null)
            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 p-5 backdrop-blur">
                <div class="flex items-center justify-between">
                    <span class="text-sm text-slate-400">Ordens de serviço abertas</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-amber-500/10 text-amber-400">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h3.28a1 1 0 0 1 .948.684l.4 1.2a1 1 0 0 0 .948.684H13a1 1 0 0 0 .948-.684l.4-1.2A1 1 0 0 1 15.28 3H17a2 2 0 0 1 2 2v3" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 14v7m-3.5-3.5 3.5 3.5 3.5-3.5" />
                        </svg>
                    </span>
                </div>
                <div class="text-3xl font-semibold mt-4">{{ $openServiceOrders }}</div>
            </div>
        @endif

        @if ($overdueInvoices !== null)
            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 p-5 backdrop-blur">
                <div class="flex items-center justify-between">
                    <span class="text-sm text-slate-400">Cobranças atrasadas</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-red-500/10 text-red-400">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </span>
                </div>
                <div class="text-3xl font-semibold mt-4 {{ $overdueInvoices > 0 ? 'text-red-400' : '' }}">{{ $overdueInvoices }}</div>
            </div>
        @endif
    </div>
</div>
