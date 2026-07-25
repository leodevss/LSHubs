<div class="mt-4">
    <h1 class="text-lg font-medium mb-6">Contrato</h1>

    @if ($customer->contract_started_at || $customer->contract_ends_at)
        <div class="rounded-2xl p-4 mb-4"
             style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <div class="text-xs opacity-50 mb-0.5">Início</div>
                    <div>{{ $customer->contract_started_at?->format('d/m/Y') ?? '—' }}</div>
                </div>
                <div>
                    <div class="text-xs opacity-50 mb-0.5">Término</div>
                    <div>{{ $customer->contract_ends_at?->format('d/m/Y') ?? '—' }}</div>
                </div>
            </div>

            @if ($customer->contract_ends_at)
                @php
                    $days = $customer->contractDaysRemaining();
                    $months = intdiv(abs($days), 30);
                @endphp
                <div class="mt-3 pt-3 text-sm" style="box-shadow: inset 0 1px 0 0 color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent);">
                    @if ($days > 0)
                        <span class="font-medium text-emerald-400">
                            {{ $days }} {{ $days === 1 ? 'dia' : 'dias' }} restante{{ $days > 1 ? 's' : '' }}
                        </span>
                        @if ($months >= 1)
                            <span class="opacity-50"> (cerca de {{ $months }} {{ $months === 1 ? 'mês' : 'meses' }})</span>
                        @endif
                    @elseif ($days === 0)
                        <span class="font-medium text-amber-400">Encerra hoje</span>
                    @else
                        <span class="font-medium text-red-400">
                            Contrato encerrado há {{ abs($days) }} {{ abs($days) === 1 ? 'dia' : 'dias' }}
                        </span>
                    @endif
                </div>
            @endif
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
        <p class="text-sm opacity-50 text-center py-12">Nenhum contrato disponível ainda. Fale com a loja se precisar de uma via.</p>
    @endif
</div>
