@php
    $money = fn ($v) => 'R$ '.number_format((float) $v, 2, ',', '.');
    $palette = ['#10b981', '#0ea5e9', '#6366f1', '#ec4899', '#f59e0b', '#14b8a6', '#8b5cf6', '#ef4444'];
    $received = $totals['total'] > 0 ? round($totals['pago'] / $totals['total'] * 100) : 0;
    $cards = [
        '' => ['label' => 'Total do mês', 'value' => $totals['total'], 'tone' => 'text-neutral-900', 'ring' => 'ring-neutral-900'],
        'pago' => ['label' => 'Recebido', 'value' => $totals['pago'], 'tone' => 'text-emerald-700', 'ring' => 'ring-emerald-500'],
        'pendente' => ['label' => 'A receber', 'value' => $totals['pendente'], 'tone' => 'text-amber-700', 'ring' => 'ring-amber-500'],
        'atrasado' => ['label' => 'Atrasado', 'value' => $totals['atrasado'], 'tone' => 'text-red-600', 'ring' => 'ring-red-500'],
    ];
@endphp
<div>
    {{-- Cabeçalho com o mês --}}
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-[26px] font-extrabold tracking-tight text-neutral-900">Cobranças</h1>
            <div class="mt-2 flex items-center gap-2">
                <button type="button" wire:click="previousMonth" aria-label="Mês anterior" class="flex h-9 w-9 items-center justify-center rounded-xl bg-white ring-1 ring-neutral-200 text-neutral-500 hover:text-neutral-900 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                </button>
                <span class="min-w-[9.5rem] text-center text-[15px] font-bold text-neutral-800">{{ $monthLabel }}</span>
                <button type="button" wire:click="nextMonth" aria-label="Próximo mês" class="flex h-9 w-9 items-center justify-center rounded-xl bg-white ring-1 ring-neutral-200 text-neutral-500 hover:text-neutral-900 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                </button>
                @unless ($isCurrentMonth)
                    <button type="button" wire:click="goToCurrentMonth" class="ml-1 text-xs font-semibold text-emerald-700 hover:underline">Voltar pra hoje</button>
                @endunless
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($overdueToCharge)
                <button type="button" wire:click="chargeAllOverdue" wire:loading.attr="disabled" wire:target="chargeAllOverdue"
                        wire:confirm="Mandar a cobrança no WhatsApp pra {{ $overdueToCharge }} {{ $overdueToCharge === 1 ? 'cliente atrasado' : 'clientes atrasados' }}? As mensagens saem uma de cada vez, com intervalo."
                        class="inline-flex items-center gap-2 rounded-xl bg-[#25D366] px-3.5 py-2.5 text-sm font-semibold text-white transition hover:brightness-105 disabled:opacity-60">
                    @include('livewire.admin.settings._icon', ['name' => 'whatsapp', 'class' => 'h-4 w-4'])
                    Cobrar atrasados ({{ $overdueToCharge }})
                </button>
            @endif
            <a href="{{ route('admin.leo', ['q' => 'Quem está devendo?']) }}" wire:navigate
               class="inline-flex items-center gap-2 rounded-xl bg-white ring-1 ring-neutral-200 pl-1.5 pr-3.5 py-1.5 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 transition">
                <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-7 w-7 rounded-full">
                Cobrar com o Léo
            </a>
        </div>
    </div>

    @if ($notice)
        <div wire:key="notice-{{ md5($notice[0].now()) }}" x-data="{ open: true }" x-show="open" x-init="setTimeout(() => open = false, 6000)" x-transition
             @class(['mb-4 flex items-start gap-3 rounded-2xl px-4 py-3 text-sm font-medium ring-1',
                     'bg-emerald-50 text-emerald-800 ring-emerald-200' => $notice[1] === 'ok',
                     'bg-amber-50 text-amber-900 ring-amber-200' => $notice[1] !== 'ok'])>
            <span class="flex-1">{{ $notice[0] }}</span>
            <button type="button" @click="open = false" class="text-xs font-semibold opacity-60 hover:opacity-100">Fechar</button>
        </div>
    @endif

    {{-- Resumo do mês (cada número também é um filtro) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-3">
        @foreach ($cards as $key => $card)
            <button type="button" wire:click="$set('status', '{{ $key }}')"
                    @class(['rounded-2xl bg-white p-4 text-left transition hover:shadow-md',
                            'ring-2 '.$card['ring'] => $status === $key,
                            'ring-1 ring-neutral-200/70' => $status !== $key])>
                <div class="text-[12.5px] font-semibold text-neutral-500">{{ $card['label'] }}</div>
                <div class="mt-1.5 text-[20px] sm:text-[22px] font-extrabold tracking-tight tabular-nums whitespace-nowrap {{ $card['tone'] }}">{{ $money($card['value']) }}</div>
                @if ($key === 'atrasado' && $totals['atrasadoCount'])
                    <div class="text-[11.5px] text-neutral-400">{{ $totals['atrasadoCount'] }} cobrança(s)</div>
                @endif
            </button>
        @endforeach
    </div>
    @if ($totals['total'] > 0)
        <div class="mb-6 flex items-center gap-3">
            <div class="h-2 flex-1 rounded-full bg-neutral-200/70 overflow-hidden"><div class="h-full rounded-full bg-emerald-500 transition-all duration-700" style="width: {{ $received }}%;"></div></div>
            <span class="text-xs font-bold text-neutral-500">{{ $received }}% recebido</span>
        </div>
    @endif

    {{-- Busca --}}
    <div class="mb-4 flex items-center gap-3">
        <div class="relative flex-1">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-neutral-400"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar cliente..."
                   class="w-full rounded-xl bg-white ring-1 ring-neutral-200 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none pl-10 pr-3.5 py-2.5 text-[16px] sm:text-sm transition">
        </div>
        @if ($status || $search)
            <button type="button" wire:click="clearFilters" class="shrink-0 text-sm font-semibold text-emerald-700 hover:underline">Limpar filtros</button>
        @endif
    </div>

    {{-- Por cliente --}}
    <div wire:loading.class="opacity-60" wire:target="search,status,previousMonth,nextMonth,goToCurrentMonth" class="transition-opacity">
        @if ($customerGroups->isEmpty())
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 text-center py-14 px-6">
                <p class="text-sm font-bold text-neutral-800">
                    @if ($status || $search)
                        Nenhuma cobrança encontrada com esse filtro em {{ $monthLabel }}.
                    @else
                        Nenhuma cobrança em {{ $monthLabel }}.
                    @endif
                </p>
                <p class="mt-1 text-sm text-neutral-500">Pra gerar uma, abra a ficha do cliente — ou diga ao Léo: <em>“cobra o João em 150 pra dia 20”</em>.</p>
            </div>
        @else
            <div class="rounded-3xl bg-white ring-1 ring-neutral-200/70 overflow-hidden divide-y divide-neutral-100 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.25)]">
                @foreach ($customerGroups as $group)
                    @php
                        $color = $palette[$group['customer']->id % count($palette)];
                        $toCharge = \App\Support\InvoiceCharger::pick($group['invoices']);
                    @endphp
                    <div wire:key="g-{{ $group['customer']->id }}" class="flex items-center hover:bg-neutral-50/70 transition">
                    <a href="{{ route('admin.customers.show', $group['customer']) }}" wire:navigate
                       class="group flex min-w-0 flex-1 items-center gap-3.5 py-3.5 pl-4 pr-2 sm:pl-5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-extrabold" style="background-color: color-mix(in srgb, {{ $color }} 14%, white); color: {{ $color }};">
                            {{ mb_strtoupper(mb_substr($group['customer']->name, 0, 1)) }}
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14.5px] font-bold text-neutral-900">{{ $group['customer']->name }}</span>
                            <span class="mt-1 flex flex-wrap gap-1.5">
                                @foreach ($group['invoices'] as $invoice)
                                    <span @class(['inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11.5px] font-semibold',
                                                  'bg-emerald-50 text-emerald-700' => $invoice->status === 'pago',
                                                  'bg-amber-50 text-amber-700' => $invoice->status === 'pendente',
                                                  'bg-red-50 text-red-600' => $invoice->status === 'atrasado'])>
                                        {{ $invoice->installmentLabel() ?: 'Vence '.$invoice->due_date->format('d/m') }}
                                        · {{ ['pago' => 'Paga', 'pendente' => 'Pendente', 'atrasado' => 'Atrasada'][$invoice->status] ?? ucfirst($invoice->status) }}
                                    </span>
                                @endforeach
                            </span>
                        </span>
                        <span class="shrink-0 text-right">
                            <span class="block text-[15px] font-extrabold tabular-nums text-neutral-900">{{ $money($group['invoices']->sum('amount')) }}</span>
                            <span class="block text-[11px] text-neutral-400">{{ $group['invoices']->count() }} {{ $group['invoices']->count() === 1 ? 'cobrança' : 'cobranças' }}</span>
                        </span>
                    </a>
                    <div class="shrink-0 pr-4 sm:pr-5">
                        @if ($toCharge && \App\Support\InvoiceCharger::recentlyCharged($toCharge))
                            <span class="inline-flex items-center gap-1 rounded-xl px-2.5 py-2 text-[11.5px] font-semibold text-emerald-700" title="Cobrado às {{ $toCharge->manual_reminder_sent_at->format('H:i') }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                <span class="hidden sm:inline">Cobrado {{ $toCharge->manual_reminder_sent_at->isToday() ? 'hoje' : 'ontem' }}</span>
                            </span>
                        @elseif ($toCharge)
                            <button type="button" wire:click="chargeCustomer({{ $group['customer']->id }})" wire:loading.attr="disabled" wire:target="chargeCustomer({{ $group['customer']->id }})"
                                    title="Cobrar no WhatsApp"
                                    @class(['inline-flex items-center gap-1.5 rounded-xl px-2.5 py-2 text-[12px] font-semibold ring-1 transition disabled:opacity-50',
                                            'bg-[#25D366] text-white ring-[#25D366] hover:brightness-105' => \App\Support\InvoiceCharger::isLate($toCharge),
                                            'bg-white text-emerald-700 ring-emerald-200 hover:bg-emerald-50' => ! \App\Support\InvoiceCharger::isLate($toCharge)])>
                                @include('livewire.admin.settings._icon', ['name' => 'whatsapp', 'class' => 'h-3.5 w-3.5'])
                                <span class="hidden sm:inline">Cobrar</span>
                            </button>
                        @else
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 text-neutral-300"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                        @endif
                    </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
