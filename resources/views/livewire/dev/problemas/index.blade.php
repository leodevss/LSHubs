@php
    $filters = ['aberto' => 'Abertos', 'resolvido' => 'Resolvidos', 'todos' => 'Todos'];
@endphp
<div>
    <x-dev.header title="Problemas relatados" subtitle="O que lojistas, clientes e visitantes avisaram pelo Léo. Também chega no seu e-mail." />

    <div class="mb-4 flex max-w-sm items-center gap-1 rounded-xl bg-white p-1 ring-1 ring-neutral-200">
        @foreach ($filters as $key => $label)
            <button type="button" wire:click="$set('status', '{{ $key }}')"
                    @class(['flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-[13px] font-semibold transition',
                            'bg-neutral-900 text-white' => $status === $key,
                            'text-neutral-500 hover:text-neutral-900' => $status !== $key])>
                {{ $label }}
                <span @class(['rounded-full px-1.5 text-[11px]', 'bg-white/20' => $status === $key, 'bg-neutral-100' => $status !== $key])>{{ $counts[$key] }}</span>
            </button>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200" wire:loading.class="opacity-60">
        @forelse ($reports as $report)
            <a href="{{ route('dev.problemas.show', $report) }}" wire:key="r-{{ $report->id }}"
               class="group flex items-start gap-3.5 px-4 py-4 transition hover:bg-neutral-50 sm:px-5 {{ ! $loop->last ? 'border-b border-neutral-100' : '' }}">
                <span @class(['mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl', 'bg-red-50 text-red-600' => $report->status === 'aberto', 'bg-emerald-50 text-emerald-600' => $report->status !== 'aberto'])>
                    @if ($report->status === 'aberto')
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" /></svg>
                    @else
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    @endif
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                        <span class="text-[14.5px] font-bold text-neutral-900">{{ $report->tenant?->name ?? ($report->source === 'landing' ? 'Visitante do lshubs.com' : 'Loja removida') }}</span>
                        <x-dev.pill :tone="['leo' => 'info', 'hub' => 'violet', 'landing' => 'warn'][$report->source] ?? 'muted'">{{ ['leo' => 'Painel', 'hub' => 'Hub', 'landing' => 'Site'][$report->source] ?? $report->source }}</x-dev.pill>
                        <span class="text-xs text-neutral-400">#{{ $report->id }} · {{ $report->created_at->setTimezone('America/Sao_Paulo')->locale('pt_BR')->diffForHumans() }}</span>
                    </span>
                    <span class="mt-0.5 line-clamp-2 block text-sm text-neutral-600">{{ $report->message }}</span>
                </span>
                <x-dev.pill :tone="$report->status === 'aberto' ? 'bad' : 'ok'">{{ $report->status === 'aberto' ? 'Aberto' : 'Resolvido' }}</x-dev.pill>
            </a>
        @empty
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-7 w-7"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                </span>
                <p class="mt-3 text-base font-bold">{{ $status === 'aberto' ? 'Nenhum problema aberto' : 'Nada por aqui' }}</p>
                <p class="mt-1 text-sm text-neutral-500">Quando um lojista tocar em "Relatar problema" no Léo, aparece aqui.</p>
            </div>
        @endforelse
    </div>
</div>
