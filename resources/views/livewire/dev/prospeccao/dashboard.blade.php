@php
    $pct = $metaDiaria > 0 ? min(100, (int) round($abordagensHoje / $metaDiaria * 100)) : 100;
    $faltam = max(0, $metaDiaria - $abordagensHoje);
    $semana = [
        ['Abordagens', $abordagensSemana, null, 'text-neutral-900', 'bg-neutral-100 text-neutral-500', 'M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5'],
        ['Respostas', $respostasSemana, $respostasHoje.' hoje', 'text-sky-600', 'bg-sky-50 text-sky-600', 'M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3'],
        ['Interessados', $interessadosSemana, null, 'text-amber-600', 'bg-amber-50 text-amber-600', 'M15.362 5.214A8.252 8.252 0 0 1 12 21 8.25 8.25 0 0 1 6.038 7.047 8.287 8.287 0 0 0 9 9.601a8.983 8.983 0 0 1 3.361-6.867 8.21 8.21 0 0 0 3 2.48Z'],
        ['Fechados', $fechadosSemana, null, 'text-emerald-600', 'bg-emerald-50 text-emerald-600', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
    ];
    $statusTone = ['novo' => 'bg-sky-500', 'abordado' => 'bg-neutral-400', 'respondeu' => 'bg-cyan-500', 'interessado' => 'bg-amber-500', 'negociando' => 'bg-violet-500', 'fechado' => 'bg-emerald-500', 'recusou' => 'bg-rose-500', 'sem_resposta' => 'bg-neutral-300'];
    $maxStatus = max(1, $porStatus->max('total'));
@endphp
<div>
    <x-dev.header title="Prospecção" subtitle="Como está a abordagem comercial do LSHubs.">
        <a href="{{ route('dev.prospeccao.prospects.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3.5 py-2.5 text-sm font-semibold text-neutral-700 ring-1 ring-neutral-200 transition hover:ring-neutral-300">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Prospect
        </a>
    </x-dev.header>

    {{-- Meta do dia --}}
    <div class="mb-4 overflow-hidden rounded-3xl p-6 text-white sm:p-7" style="background: linear-gradient(125deg, #0a4d3f 0%, #0d7a5f 45%, #10b981 100%);">
        <div class="flex flex-wrap items-center gap-6">
            <div class="relative h-24 w-24 shrink-0">
                <svg viewBox="0 0 36 36" class="h-24 w-24 -rotate-90">
                    <circle cx="18" cy="18" r="15.5" fill="none" stroke="rgba(255,255,255,.18)" stroke-width="3.2" />
                    <circle cx="18" cy="18" r="15.5" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-dasharray="{{ round(97.4 * $pct / 100, 1) }} 97.4" />
                </svg>
                <span class="absolute inset-0 flex flex-col items-center justify-center leading-none">
                    <span class="text-2xl font-extrabold">{{ $abordagensHoje }}</span>
                    <span class="mt-0.5 text-[11px] font-semibold text-white/75">de {{ $metaDiaria }}</span>
                </span>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-white/70">Abordagens hoje</p>
                <p class="mt-1 text-2xl font-extrabold leading-tight">
                    @if ($faltam === 0) Meta batida! @else Faltam {{ $faltam }} pra meta @endif
                </p>
                <p class="mt-0.5 text-sm text-white/80">{{ $abordagensHoje }} / meta {{ $metaDiaria }} por dia</p>
            </div>
            <a href="{{ route('dev.prospeccao.fila') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-emerald-800 shadow-sm transition hover:bg-emerald-50">
                Ir pra fila do dia
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
            </a>
        </div>
    </div>

    {{-- Semana --}}
    <p class="mb-2 px-1 text-[11px] font-extrabold uppercase tracking-[0.14em] text-neutral-400">Esta semana</p>
    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($semana as [$sLabel, $sValue, $sSub, $sTone, $sIconTone, $sIcon])
            <div class="rounded-2xl bg-white p-4 ring-1 ring-neutral-200 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[12.5px] font-semibold text-neutral-500">{{ $sLabel }}</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $sIconTone }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-[18px] w-[18px]"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $sIcon }}" /></svg>
                    </span>
                </div>
                <div class="mt-3 text-[28px] font-extrabold tabular-nums {{ $sTone }}">{{ $sValue }}</div>
                <div class="text-xs text-neutral-400">{{ $sSub ?? ' ' }}</div>
            </div>
        @endforeach
    </div>

    <div class="mb-4 grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        {{-- Gráfico --}}
        <section class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
            <div class="flex items-center justify-between">
                <h2 class="text-[15px] font-bold">Abordagens por dia</h2>
                <span class="text-xs text-neutral-400">últimos 14 dias</span>
            </div>
            <div class="mt-5 flex h-40 items-end gap-1.5">
                @foreach ($grafico as $ponto)
                    <div class="group relative flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                        @if ($ponto['total'] > 0)
                            <span class="text-[10px] font-bold text-neutral-500">{{ $ponto['total'] }}</span>
                        @endif
                        <div @class(['w-full rounded-md transition', 'bg-emerald-500 group-hover:bg-emerald-600' => $ponto['total'] > 0, 'bg-neutral-100' => $ponto['total'] === 0])
                             style="height: {{ $ponto['total'] > 0 ? max(6, ($ponto['total'] / $maiorDia) * 80) : 3 }}%" title="{{ $ponto['label'] }}: {{ $ponto['total'] }}"></div>
                        <span class="text-[9.5px] text-neutral-400 {{ $loop->index % 2 ? 'hidden sm:block' : '' }}">{{ $ponto['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Taxas --}}
        <section class="grid gap-3">
            @foreach ([['Taxa de resposta', $taxaResposta, 'respondidos sobre total abordado', '#0ea5e9'], ['Taxa de conversão', $taxaConversao, 'fechados sobre total abordado', '#10b981']] as [$tLabel, $tValue, $tSub, $tColor])
                <div class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
                    <div class="flex items-baseline justify-between">
                        <span class="text-[13px] font-semibold text-neutral-500">{{ $tLabel }}</span>
                        <span class="text-2xl font-extrabold">{{ number_format($tValue * 100, 0) }}%</span>
                    </div>
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-neutral-100"><div class="h-full rounded-full" style="width: {{ min(100, $tValue * 100) }}%; background-color: {{ $tColor }};"></div></div>
                    <p class="mt-1.5 text-xs text-neutral-400">{{ $tSub }}</p>
                </div>
            @endforeach
        </section>
    </div>

    {{-- Por status --}}
    <section class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-[15px] font-bold">Prospects por status</h2>
            <span class="text-xs font-semibold tabular-nums text-neutral-500">{{ $totalProspects }} no total</span>
        </div>
        {{-- Cada linha é o estágio atual, não o histórico: os 8 juntos é que somam tudo. --}}
        <p class="mt-0.5 text-xs text-neutral-400">Onde cada um está agora. {{ $totalJaContatado }} já foram contatados (todos menos "Novo").</p>
        <div class="mt-4 grid gap-x-8 gap-y-1 sm:grid-cols-2">
            @foreach ($porStatus as $item)
                <a href="{{ route('dev.prospeccao.prospects.index', ['status' => $item['status']]) }}" class="group flex items-center gap-3 rounded-xl px-2 py-2 transition hover:bg-neutral-50">
                    <span class="w-24 shrink-0 text-[13px] font-semibold text-neutral-700">{{ $item['label'] }}</span>
                    <span class="h-2.5 flex-1 overflow-hidden rounded-full bg-neutral-100">
                        <span class="block h-full rounded-full {{ $statusTone[$item['status']] ?? 'bg-neutral-400' }}" style="width: {{ $item['total'] ? max(4, $item['total'] / $maxStatus * 100) : 0 }}%"></span>
                    </span>
                    <span class="w-8 shrink-0 text-right text-sm font-bold tabular-nums text-neutral-800">{{ $item['total'] }}</span>
                </a>
            @endforeach
        </div>
    </section>
</div>
