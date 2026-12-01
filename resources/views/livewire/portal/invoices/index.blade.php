@php
    $fg = $theme['foreground'];
    $btn = $theme['button'];
    $display = "font-family: 'Nunito', ui-rounded, system-ui, sans-serif;";
    $glass = "background-color: color-mix(in srgb, {$fg} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 10%, transparent);";
    $soft = "color: color-mix(in srgb, {$fg} 62%, transparent);";
    $primary = "background-color: {$btn}; color: {$theme['text']};";
    $today = now()->startOfDay();
    $urgent = $openInvoices->first();
    $overdueCount = $openInvoices->filter(fn ($i) => $i->status === 'atrasado' || $i->due_date->lt($today))->count();
    $paidThisYear = $paidInvoices->filter(fn ($i) => ($i->paid_at ?? $i->due_date)->isCurrentYear())->sum('amount');
    $money = function ($v) {
        [$int, $cents] = explode(',', number_format((float) $v, 2, ',', '.'));
        return '<span class="text-[0.55em] font-bold opacity-60">R$</span> '.$int.'<span class="text-[0.6em]">,'.$cents.'</span>';
    };
    $months = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
@endphp
<div class="mt-4" x-data="{ tab: '{{ $openInvoices->isNotEmpty() ? 'abertas' : 'pagas' }}' }">
    @include('livewire.portal._page-head', ['title' => 'Cobranças'])

    {{-- Resumo --}}
    @if ($openInvoices->isNotEmpty())
        <div class="ardesk-fade-up overflow-hidden rounded-[28px] p-5" style="animation-delay: 40ms; {{ $overdueCount ? 'background: linear-gradient(135deg, #dc2626, #991b1b); color: #fff;' : 'background: linear-gradient(135deg, '.$btn.' 0%, color-mix(in srgb, '.$btn.' 65%, #000) 100%); color: '.$theme['text'].';' }}">
            <p class="text-[12px] font-extrabold uppercase tracking-[0.14em] opacity-75">Em aberto</p>
            <p class="mt-1 text-[38px] font-extrabold leading-none tracking-tight" style="{{ $display }}">{!! $money($openTotal) !!}</p>
            <p class="mt-2 text-[14px] font-semibold opacity-85">
                {{ $openInvoices->count() }} {{ $openInvoices->count() === 1 ? 'cobrança' : 'cobranças' }}
                @if ($overdueCount) · {{ $overdueCount }} {{ $overdueCount === 1 ? 'atrasada' : 'atrasadas' }} @endif
            </p>
            <a href="{{ route('portal.invoices.show', $urgent) }}" class="mt-4 flex h-12 items-center justify-center gap-2 rounded-2xl bg-white text-[15px] font-extrabold transition hover:brightness-95" style="color: {{ $overdueCount ? '#b91c1c' : $btn }};">
                Pagar {{ $overdueCount ? 'a atrasada' : 'a próxima' }} · R$ {{ number_format((float) $urgent->amount, 2, ',', '.') }}
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
            </a>
        </div>
    @elseif ($paidInvoices->isNotEmpty())
        <div class="ardesk-fade-up flex items-center gap-4 rounded-[28px] p-5" style="{{ $glass }} animation-delay: 40ms;">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-500 text-white">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
            </span>
            <div>
                <p class="text-[18px] font-extrabold leading-tight" style="{{ $display }}">Tudo em dia!</p>
                <p class="text-[13.5px] font-medium" style="{{ $soft }}">Nenhuma cobrança em aberto. Obrigado pela pontualidade.</p>
            </div>
        </div>
    @endif

    @if ($openInvoices->isNotEmpty() || $paidInvoices->isNotEmpty())
        {{-- Abas --}}
        <div class="ardesk-fade-up mt-5 flex rounded-2xl p-1" style="background-color: color-mix(in srgb, {{ $fg }} 6%, transparent); animation-delay: 80ms;">
            <button type="button" @click="tab = 'abertas'" class="flex-1 rounded-xl py-2.5 text-[13.5px] font-bold transition" :style="tab === 'abertas' ? @js($primary) : 'opacity: .6'">
                Em aberto <span class="ml-0.5 opacity-70">{{ $openInvoices->count() }}</span>
            </button>
            <button type="button" @click="tab = 'pagas'" class="flex-1 rounded-xl py-2.5 text-[13.5px] font-bold transition" :style="tab === 'pagas' ? @js($primary) : 'opacity: .6'">
                Pagas <span class="ml-0.5 opacity-70">{{ $paidInvoices->count() }}</span>
            </button>
        </div>

        {{-- Em aberto --}}
        <div x-show="tab === 'abertas'" class="mt-3 space-y-2">
            @forelse ($openInvoices as $invoice)
                @php
                    $late = $invoice->status === 'atrasado' || $invoice->due_date->lt($today);
                    $d = $today->diffInDays($invoice->due_date->copy()->startOfDay(), false);
                @endphp
                <a href="{{ route('portal.invoices.show', $invoice) }}" wire:key="open-{{ $invoice->id }}"
                   class="ardesk-fade-up group flex items-center gap-3.5 rounded-3xl p-3.5 transition active:scale-[0.98]"
                   style="{{ $glass }} {{ $late ? 'box-shadow: inset 0 0 0 1.5px color-mix(in srgb, #ef4444 45%, transparent);' : '' }} animation-delay: {{ min($loop->index, 6) * 50 }}ms;">
                    <span class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl leading-none"
                          style="{{ $late ? 'background-color: color-mix(in srgb, #ef4444 14%, transparent); color: #dc2626;' : 'background-color: color-mix(in srgb, '.$btn.' 12%, transparent); color: '.$btn.';' }}">
                        <span class="text-[20px] font-extrabold" style="{{ $display }}">{{ $invoice->due_date->format('d') }}</span>
                        <span class="mt-0.5 text-[11px] font-bold uppercase">{{ $months[$invoice->due_date->month - 1] }}</span>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[17px] font-extrabold leading-tight tabular-nums">R$ {{ number_format((float) $invoice->amount, 2, ',', '.') }}</p>
                        <p class="mt-0.5 truncate text-[12.5px] font-medium" style="{{ $soft }}">
                            {{ collect([$invoice->installmentLabel(), $invoice->description])->filter()->implode(' · ') ?: 'Cobrança' }}
                        </p>
                        <p class="mt-1 text-[12px] font-bold {{ $late ? 'text-red-500' : '' }}" @unless ($late) style="color: {{ $btn }};" @endunless>
                            @if ($late) Atrasada há {{ abs($d) }} {{ abs($d) === 1 ? 'dia' : 'dias' }}
                            @elseif ($d === 0) Vence hoje
                            @elseif ($d === 1) Vence amanhã
                            @else Vence em {{ $d }} dias @endif
                        </p>
                    </div>
                    <span class="flex h-10 shrink-0 items-center rounded-full px-4 text-[13px] font-extrabold" style="{{ $late ? 'background-color: #dc2626; color: #fff;' : $primary }}">Pagar</span>
                </a>
            @empty
                <p class="rounded-3xl p-8 text-center text-[14px] font-medium" style="{{ $glass }} {{ $soft }}">Nenhuma cobrança em aberto.</p>
            @endforelse
        </div>

        {{-- Pagas --}}
        <div x-show="tab === 'pagas'" x-cloak class="mt-3">
            @if ($paidInvoices->isNotEmpty())
                <p class="mb-2 px-1 text-[12.5px] font-bold" style="{{ $soft }}">Você já pagou R$ {{ number_format((float) $paidThisYear, 2, ',', '.') }} em {{ now()->year }}.</p>
            @endif
            <div class="overflow-hidden rounded-3xl" style="{{ $glass }}">
                @forelse ($paidInvoices as $invoice)
                    <a href="{{ route('portal.invoices.show', $invoice) }}" wire:key="paid-{{ $invoice->id }}"
                       class="flex items-center gap-3 px-4 py-3.5 transition hover:brightness-105" @unless ($loop->first) style="border-top: 1px solid color-mix(in srgb, {{ $fg }} 8%, transparent);" @endunless>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-600">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[14.5px] font-bold tabular-nums">R$ {{ number_format((float) $invoice->amount, 2, ',', '.') }}</p>
                            <p class="truncate text-[12px] font-medium" style="{{ $soft }}">
                                Paga em {{ ($invoice->paid_at ?? $invoice->due_date)->format('d/m/Y') }}{{ $invoice->installmentLabel() ? ' · '.$invoice->installmentLabel() : '' }}{{ $invoice->description ? ' · '.$invoice->description : '' }}
                            </p>
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 opacity-40"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </a>
                @empty
                    <p class="p-8 text-center text-[14px] font-medium" style="{{ $soft }}">Nenhuma cobrança paga ainda.</p>
                @endforelse
            </div>
        </div>
    @else
        <div class="rounded-3xl p-10 text-center" style="{{ $glass }}">
            <p class="text-[15px] font-bold">Nenhuma cobrança por aqui.</p>
            <p class="mt-1 text-[13px]" style="{{ $soft }}">Quando a loja gerar uma, ela aparece nesta tela.</p>
        </div>
    @endif
</div>
