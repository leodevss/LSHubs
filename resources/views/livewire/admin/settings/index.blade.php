@php
    $tones = [
        'ok' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'warn' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'muted' => 'bg-neutral-100 text-neutral-600 ring-neutral-200',
    ];
    $dots = ['ok' => 'bg-emerald-500', 'warn' => 'bg-amber-500', 'info' => 'bg-sky-500', 'muted' => 'bg-neutral-400'];
    $total = $steps->count();
    $pct = $total ? (int) round($done / $total * 100) : 100;
    $pending = $steps->where('done', false)->values();
@endphp
<div wire:init="load">
    @include('livewire.admin.settings._tabs')

    <div class="mb-5">
        <h1 class="text-2xl font-semibold tracking-tight">Configurações</h1>
        <p class="mt-1 text-sm text-slate-500">Tudo da sua conta num lugar só. Toque num cartão pra ajustar.</p>
    </div>


    {{-- Progresso da configuração --}}
    <div class="mb-8 overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
        <div class="flex flex-wrap items-center gap-5 p-5 sm:p-6">
            <div class="relative h-16 w-16 shrink-0">
                <svg viewBox="0 0 36 36" class="h-16 w-16 -rotate-90">
                    <circle cx="18" cy="18" r="15.5" fill="none" stroke="#eef2f0" stroke-width="3.5" />
                    <circle cx="18" cy="18" r="15.5" fill="none" stroke="#0d7a5f" stroke-width="3.5" stroke-linecap="round"
                            stroke-dasharray="{{ round(97.4 * $pct / 100, 1) }} 97.4" class="transition-all duration-700" />
                </svg>
                <span class="absolute inset-0 flex items-center justify-center text-[15px] font-bold text-neutral-900">{{ $pct }}%</span>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[15px] font-semibold text-neutral-900">
                    @if ($pending->isEmpty())
                        Sua conta está toda configurada.
                    @else
                        {{ $done }} de {{ $total }} passos prontos
                    @endif
                </p>
                <p class="mt-0.5 text-sm text-slate-500">
                    @if ($pending->isEmpty())
                        Seus clientes já têm a experiência completa.
                    @else
                        Falta pouco. O próximo passo é: <b class="font-semibold text-neutral-700">{{ $pending->first()['label'] }}</b>.
                    @endif
                </p>
            </div>
            @if ($pending->isNotEmpty())
                <a href="{{ route($pending->first()['route']) }}" class="shrink-0 rounded-xl px-4 py-2.5 text-sm font-semibold text-white transition hover:brightness-110" style="background-color: #0d7a5f;">Continuar</a>
            @endif
        </div>
        @if ($pending->count() > 1)
            <div class="flex flex-wrap gap-2 border-t border-neutral-100 bg-neutral-50/60 px-5 py-3 sm:px-6">
                @foreach ($steps as $step)
                    <a href="{{ route($step['route']) }}" @class([
                        'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 transition',
                        'bg-white text-neutral-400 ring-neutral-200 line-through' => $step['done'],
                        'bg-white text-neutral-700 ring-neutral-300 hover:ring-neutral-400' => ! $step['done'],
                    ])>
                        @if ($step['done'])
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#0d7a5f" stroke-width="3" class="h-3 w-3"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                        @else
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        @endif
                        {{ $step['label'] }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    @foreach ($cards as $group => $items)
        <h2 class="mb-3 px-1 text-[11px] font-extrabold uppercase tracking-[0.14em] text-neutral-400">{{ $group }}</h2>
        <div class="mb-8 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($items as $card)
                <a href="{{ route($card['route']) }}" class="group flex flex-col rounded-2xl bg-white p-5 ring-1 ring-neutral-200 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-neutral-200/60 hover:ring-neutral-300">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl" style="background-color: #eef6f2; color: #0d7a5f;">
                            @include('livewire.admin.settings._icon', ['name' => $card['icon']])
                        </span>
                        <span class="inline-flex max-w-[60%] items-center gap-1.5 truncate rounded-full px-2.5 py-1 text-[11.5px] font-semibold ring-1 {{ $tones[$card['status'][1]] }}">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $dots[$card['status'][1]] }}"></span>
                            <span class="truncate">{{ $card['status'][0] }}</span>
                        </span>
                    </div>
                    <p class="mt-4 text-[15px] font-semibold text-neutral-900">{{ $card['title'] }}</p>
                    <p class="mt-1 flex-1 text-[13px] leading-relaxed text-slate-500">{{ $card['desc'] }}</p>
                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-neutral-100 pt-3">
                        <span class="truncate text-xs font-medium text-neutral-500">{{ $card['meta'] ?? ' ' }}</span>
                        <span class="flex shrink-0 items-center gap-1 text-xs font-semibold transition group-hover:gap-1.5" style="color: #0d7a5f;">
                            Abrir
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    @endforeach

    <a href="{{ route('admin.leo') }}" class="flex items-center gap-4 rounded-2xl p-5 text-white transition hover:brightness-110" style="background: linear-gradient(120deg, #0d7a5f, #10b981 60%, #0ea5e9);">
        <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-11 w-11 shrink-0 rounded-full ring-2 ring-white/40">
        <span class="min-w-0 flex-1">
            <span class="block text-[15px] font-semibold">Prefere que o Léo configure com você?</span>
            <span class="mt-0.5 block text-[13px] text-white/85">Ele conecta o WhatsApp, o Asaas e cadastra o primeiro cliente pela conversa.</span>
        </span>
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
    </a>
</div>
