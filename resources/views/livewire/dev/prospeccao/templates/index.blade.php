<div>
    <x-dev.header title="Templates" subtitle="Mensagens prontas pra abordagem e pras objeções.">
        <a href="{{ route('dev.prospeccao.templates.create') }}?tipo={{ $tipo }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#0d7a5f] px-4 py-2.5 text-sm font-semibold text-white transition hover:brightness-110">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Novo template
        </a>
    </x-dev.header>

    <div class="mb-4 flex max-w-md items-center gap-1 rounded-xl bg-white p-1 ring-1 ring-neutral-200">
        @foreach (\App\Models\MessageTemplate::tipos() as $value => $tipoLabel)
            <button type="button" wire:click="$set('tipo', '{{ $value }}')"
                    @class(['flex-1 rounded-lg px-3 py-2 text-center text-[13px] font-semibold transition',
                            'bg-neutral-900 text-white' => $tipo === $value,
                            'text-neutral-500 hover:text-neutral-900' => $tipo !== $value])>
                {{ $tipoLabel }}
            </button>
        @endforeach
    </div>

    <p class="mb-4 max-w-2xl px-1 text-xs text-neutral-500">
        @if ($tipo === 'objecao')
            Respostas prontas pra copiar e colar no meio da conversa, quando o prospect responder com uma objeção. Nunca envia nada sozinho.
        @else
            Use <code class="rounded bg-neutral-100 px-1">@{{nome}}</code>, <code class="rounded bg-neutral-100 px-1">@{{gancho}}</code>, <code class="rounded bg-neutral-100 px-1">@{{cidade}}</code> e <code class="rounded bg-neutral-100 px-1">@{{saudacao}}</code> no texto. Vários passos do mesmo segmento viram uma sequência na Fila do dia.
        @endif
    </p>

    <div class="grid gap-3 md:grid-cols-2">
        @forelse ($templates as $template)
            <article wire:key="tp-{{ $template->id }}" class="flex flex-col overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200" x-data="{ copiado: false }">
                <div class="flex items-start justify-between gap-3 px-5 pb-3 pt-4">
                    <div class="min-w-0">
                        <p class="truncate text-[15px] font-bold">{{ $template->titulo }}</p>
                        @if ($template->tipo === 'abordagem')
                            <div class="mt-1 flex flex-wrap gap-1.5">
                                <x-dev.pill>{{ $template->segmento ? \App\Models\Prospect::segmentos()[$template->segmento] : 'Todos os segmentos' }}</x-dev.pill>
                                <x-dev.pill tone="info">Passo {{ $template->ordem }}</x-dev.pill>
                            </div>
                        @endif
                    </div>
                    <button type="button" @click="navigator.clipboard.writeText({{ Illuminate\Support\Js::from($template->corpo) }}); copiado = true; setTimeout(() => copiado = false, 1500)"
                            class="shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-semibold ring-1 transition"
                            :class="copiado ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'text-neutral-600 ring-neutral-200 hover:ring-neutral-300'">
                        <span x-show="! copiado">Copiar</span>
                        <span x-show="copiado" x-cloak>Copiado!</span>
                    </button>
                </div>
                <div class="mx-4 flex-1 rounded-xl p-2.5" style="background-color: #efeae2;">
                    <p class="max-h-40 overflow-hidden whitespace-pre-line rounded-xl rounded-tl-sm bg-white px-3 py-2 text-[13px] leading-relaxed text-neutral-800 shadow-sm">{{ $template->corpo }}</p>
                </div>
                <div class="mt-3 flex items-center justify-end gap-1 border-t border-neutral-100 px-3 py-2">
                    <a href="{{ route('dev.prospeccao.templates.edit', $template) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-neutral-600 hover:bg-neutral-100">Editar</a>
                    <button type="button" wire:click="excluir({{ $template->id }})" wire:confirm="Excluir este template?" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">Excluir</button>
                </div>
            </article>
        @empty
            <div class="rounded-2xl bg-white px-6 py-12 text-center text-sm text-neutral-500 ring-1 ring-neutral-200 md:col-span-2">Nenhum template cadastrado ainda.</div>
        @endforelse
    </div>
</div>
