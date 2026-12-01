<div class="mt-4">
    @include('livewire.portal._page-head', ['title' => 'Seu contrato', 'subtitle' => 'Prazo, mensalidade e o documento assinado.'])

    @if ($customer->contract_started_at || $customer->contract_ends_at)
        @php
            $days = $customer->contractDaysRemaining();
            $total = $customer->contract_started_at && $customer->contract_ends_at ? max(1, $customer->contract_started_at->diffInDays($customer->contract_ends_at)) : null;
            $progress = $total ? (int) max(0, min(100, round($customer->contract_started_at->diffInDays(now()) / $total * 100))) : null;
            $card = 'background-color: color-mix(in srgb, '.$theme['foreground'].' 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, '.$theme['foreground'].' 10%, transparent);';
        @endphp
        <div class="rounded-3xl p-5 mb-4" style="{{ $card }}">
            @if ($days !== null)
                <div class="text-[13px] font-semibold opacity-60">{{ $days >= 0 ? 'Tempo restante' : 'Situação' }}</div>
                <div class="mt-1 text-[34px] font-black leading-none" style="font-family: 'Nunito', ui-rounded, sans-serif; color: {{ $days >= 0 ? $theme['button'] : '#dc2626' }};">
                    @if ($days > 0)
                        {{ $days }} <span class="text-[18px] font-extrabold">{{ $days === 1 ? 'dia' : 'dias' }}</span>
                    @elseif ($days === 0)
                        Encerra hoje
                    @else
                        Encerrado
                    @endif
                </div>
                @if ($days < 0)
                    <div class="mt-1 text-sm opacity-70">Terminou há {{ abs($days) }} {{ abs($days) === 1 ? 'dia' : 'dias' }}. Fale com a loja pra renovar.</div>
                @elseif (intdiv($days, 30) >= 1)
                    <div class="mt-1 text-sm opacity-60">cerca de {{ intdiv($days, 30) }} {{ intdiv($days, 30) === 1 ? 'mês' : 'meses' }}</div>
                @endif
            @endif

            @if ($progress !== null)
                <div class="mt-4 h-2 overflow-hidden rounded-full" style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
                    <div class="h-full rounded-full" style="width: {{ $progress }}%; background-color: {{ $theme['button'] }};"></div>
                </div>
            @endif

            <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div><div class="text-[12px] opacity-50">Início</div><div class="font-bold">{{ $customer->contract_started_at?->format('d/m/Y') ?? '—' }}</div></div>
                <div><div class="text-[12px] opacity-50">Término</div><div class="font-bold">{{ $customer->contract_ends_at?->format('d/m/Y') ?? '—' }}</div></div>
                @if ($customer->contract_monthly_value)
                    <div class="col-span-2"><div class="text-[12px] opacity-50">Mensalidade</div><div class="font-bold">R$ {{ number_format((float) $customer->contract_monthly_value, 2, ',', '.') }}</div></div>
                @endif
            </div>
        </div>
    @endif

    @if ($customer->contractUrl())
        <div class="rounded-2xl overflow-hidden mb-4"
             style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
            <iframe src="{{ $customer->contractUrl() }}" class="w-full border-0" style="height: 60vh;"></iframe>
        </div>
        <a href="{{ $customer->contractUrl() }}" target="_blank" rel="noopener" download
           style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
           class="block text-center rounded-xl py-2.5 text-sm font-semibold transition active:scale-[0.98]">
            Baixar contrato
        </a>
    @else
        <p class="text-sm opacity-50 text-center py-8">O documento do contrato ainda não foi anexado. Fale com a loja se precisar de uma via.</p>
    @endif
</div>
