@php
    $cores = ['novo' => '#0ea5e9', 'abordado' => '#94a3b8', 'respondeu' => '#06b6d4', 'interessado' => '#f59e0b', 'negociando' => '#8b5cf6', 'fechado' => '#10b981', 'recusou' => '#f43f5e', 'sem_resposta' => '#cbd5e1'];
    $temp = ['quente' => ['🔥', 'bad'], 'morno' => ['☀️', 'warn'], 'frio' => ['❄️', 'info']];
@endphp
<div>
    <x-dev.header title="Funil" subtitle="Todos os prospects por etapa. Arraste pros lados pra ver as outras colunas." />

    <div class="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-4 sm:mx-0 sm:px-0" style="scroll-padding-left: 1rem;">
        @foreach ($colunas as $coluna)
            <section class="flex w-[17rem] shrink-0 snap-start flex-col rounded-2xl bg-neutral-100/70 p-2.5 ring-1 ring-neutral-200/70">
                <div class="mb-2.5 flex items-center gap-2 px-1.5 pt-1">
                    <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $cores[$coluna['status']] ?? '#94a3b8' }};"></span>
                    <h2 class="flex-1 text-[13px] font-bold text-neutral-800">{{ $coluna['label'] }}</h2>
                    <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-bold tabular-nums text-neutral-500 ring-1 ring-neutral-200">{{ $coluna['prospects']->count() }}</span>
                </div>

                <div class="space-y-2">
                    @forelse ($coluna['prospects'] as $prospect)
                        <div wire:key="p-{{ $prospect->id }}" class="rounded-xl bg-white p-3 shadow-sm ring-1 ring-neutral-200/80" style="border-left: 3px solid {{ $cores[$coluna['status']] ?? '#94a3b8' }};">
                            <a href="{{ route('dev.prospeccao.prospects.show', $prospect) }}" class="block">
                                <span class="block truncate text-[14px] font-bold text-neutral-900 transition hover:text-emerald-700">{{ $prospect->nome_negocio }}</span>
                                <span class="block truncate text-xs text-neutral-500">{{ \App\Models\Prospect::segmentos()[$prospect->segmento] }}{{ $prospect->cidade ? ' · '.$prospect->cidade : '' }}</span>
                            </a>
                            <div class="mt-2.5 flex items-center justify-between gap-2">
                                <span class="flex items-center gap-1.5">
                                    <x-dev.pill :tone="$temp[$prospect->temperatura][1] ?? 'info'">{{ $temp[$prospect->temperatura][0] ?? '' }} {{ \App\Models\Prospect::temperaturas()[$prospect->temperatura] }}</x-dev.pill>
                                    @if ($prospect->data_proximo_followup)
                                        <span @class(['text-[11px] font-semibold', 'text-amber-600' => $prospect->followupVencido(), 'text-neutral-400' => ! $prospect->followupVencido()])>{{ $prospect->data_proximo_followup->format('d/m') }}</span>
                                    @endif
                                </span>
                                <select wire:change="mover({{ $prospect->id }}, $event.target.value)" aria-label="Mover pra outra etapa"
                                        class="max-w-[6.5rem] rounded-lg border-0 bg-neutral-50 py-1 pl-2 pr-6 text-[11.5px] font-semibold text-neutral-600 ring-1 ring-neutral-200 focus:outline-none focus:ring-emerald-400/40">
                                    <option value="" selected disabled>Mover...</option>
                                    @foreach (\App\Models\Prospect::statuses() as $value => $label)
                                        @if ($value !== $prospect->status)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl border-2 border-dashed border-neutral-200 px-3 py-6 text-center text-xs font-medium text-neutral-400">Vazio</div>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
</div>
