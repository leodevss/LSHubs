@php
    $palette = ['#10b981', '#0ea5e9', '#6366f1', '#ec4899', '#f59e0b', '#14b8a6', '#8b5cf6', '#ef4444'];
@endphp
<div x-data="{ toast: '' }" x-on:prospect-atualizado.window="toast = $event.detail.mensagem; setTimeout(() => toast = '', 2500)">
    <x-dev.header title="Fila do dia" :subtitle="$fila->count() ? $fila->count().' '.($fila->count() === 1 ? 'prospect' : 'prospects').' pra abordar hoje. Um de cada vez.' : 'Nada pendente por hoje.'">
        <a href="{{ route('dev.prospeccao.prospects.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3.5 py-2.5 text-sm font-semibold text-neutral-700 ring-1 ring-neutral-200 transition hover:ring-neutral-300">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Prospect
        </a>
    </x-dev.header>

    @if ($cidades->isNotEmpty())
        <div class="-mx-4 mb-4 flex gap-1.5 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0 [scrollbar-width:none]">
            @foreach (collect(['' => 'Todas as cidades'])->merge($cidades->mapWithKeys(fn ($c) => [$c => $c])) as $cidadeValor => $cidadeLabel)
                <button type="button" wire:click="$set('cidade', @js($cidadeValor))"
                        @class(['shrink-0 rounded-full px-3.5 py-1.5 text-[13px] font-semibold transition',
                                'bg-neutral-900 text-white' => $cidade === $cidadeValor,
                                'bg-white text-neutral-600 ring-1 ring-neutral-200 hover:ring-neutral-300' => $cidade !== $cidadeValor])>
                    {{ $cidadeLabel }}
                </button>
            @endforeach
        </div>
    @endif

    <div class="space-y-4" wire:loading.class="opacity-60">
        @forelse ($fila as $prospect)
            @php
                $mensagemAtual = $this->mensagens[$prospect->id] ?? '';
                $linkWhatsapp = $prospect->linkWhatsapp($mensagemAtual);
                $vencido = $prospect->status !== 'novo';
                $color = $palette[$prospect->id % count($palette)];
                $sequencia = $sequenciasPorSegmento->get($prospect->segmento) ?? $sequenciasPorSegmento->get('_todos') ?? collect();
            @endphp
            <article wire:key="f-{{ $prospect->id }}" class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                {{-- Quem --}}
                <div class="flex items-start gap-3.5 p-5 pb-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-base font-extrabold" style="background-color: color-mix(in srgb, {{ $color }} 14%, white); color: {{ $color }};">{{ mb_strtoupper(mb_substr($prospect->nome_negocio, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('dev.prospeccao.prospects.show', $prospect) }}" class="block truncate text-[16px] font-bold text-neutral-900 transition hover:text-emerald-700">{{ $prospect->nome_negocio }}</a>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                            <x-dev.pill>{{ \App\Models\Prospect::segmentos()[$prospect->segmento] }}</x-dev.pill>
                            @if ($vencido)
                                <x-dev.pill tone="warn">Follow-up vencido</x-dev.pill>
                            @else
                                <x-dev.pill tone="info">Novo</x-dev.pill>
                            @endif
                            <span class="text-xs text-neutral-400">{{ $prospect->cidade ?: 'Cidade não informada' }}</span>
                        </div>
                    </div>
                    @if ($prospect->linkInstagram())
                        <a href="{{ $prospect->linkInstagram() }}" target="_blank" rel="noopener" class="inline-flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-semibold text-white transition hover:brightness-110" style="background: linear-gradient(45deg, #f59e0b, #ec4899, #8b5cf6);">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4" /><circle cx="17.5" cy="6.5" r="1" fill="currentColor" /></svg>
                            <span class="hidden sm:inline">{{ '@'.ltrim($prospect->instagram_handle, '@') }}</span>
                        </a>
                    @endif
                </div>

                <div class="space-y-3 px-5 pb-4">
                    {{-- Gancho --}}
                    @if ($prospect->gancho)
                        <div class="rounded-xl border-l-4 border-amber-400 bg-amber-50/70 px-3.5 py-2.5">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Gancho</p>
                            <p class="mt-0.5 text-sm text-neutral-800">Reparei que {{ $prospect->gancho }}</p>
                        </div>
                    @else
                        <div>
                            <p class="mb-1.5 text-xs text-neutral-400">Sem gancho ainda: bate o olho no Instagram e escolhe o que bater.</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach (\App\Models\Prospect::sugestoesGancho() as $sugestao)
                                    <button type="button" wire:click="usarSugestaoGancho({{ $prospect->id }}, @js($sugestao))"
                                            class="rounded-full bg-neutral-50 px-3 py-1.5 text-left text-xs text-neutral-600 ring-1 ring-neutral-200 transition hover:bg-amber-50 hover:text-amber-800 hover:ring-amber-200">
                                        {{ $sugestao }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Mensagem --}}
                    @if ($sequencia->count() > 1)
                        @php
                            // Sugestão, não trava: quantas "enviada" ele já tem decide o próximo passo.
                            $passoSugerido = min($prospect->enviadas_count + 1, $sequencia->count());
                        @endphp
                        <div>
                            <p class="mb-1.5 text-xs text-neutral-400">Sequência de abordagem -- manda um passo de cada vez, espera a resposta antes do próximo:</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($sequencia as $index => $passo)
                                    @php
                                        $numero = $index + 1;
                                    @endphp
                                    <button type="button" wire:click="usarPasso({{ $prospect->id }}, {{ $passo->id }})"
                                            @class(['rounded-full px-3 py-1.5 text-xs font-semibold ring-1 transition',
                                                    'bg-emerald-600 text-white ring-emerald-600' => $numero === $passoSugerido,
                                                    'bg-emerald-50 text-emerald-700 ring-emerald-200' => $numero < $passoSugerido,
                                                    'bg-white text-neutral-600 ring-neutral-200 hover:ring-neutral-300' => $numero > $passoSugerido])>
                                        @if ($numero < $passoSugerido) ✓ @endif{{ $numero }}. {{ $passo->titulo }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <select wire:model="templateEscolhido.{{ $prospect->id }}" wire:change="aplicarTemplate({{ $prospect->id }})"
                                class="w-full rounded-xl border-0 bg-neutral-50 px-3.5 py-2.5 text-sm ring-1 ring-neutral-200 sm:max-w-xs">
                            <option value="">Usar template...</option>
                            @foreach ($templates as $template)
                                <option value="{{ $template->id }}">{{ $template->titulo }}</option>
                            @endforeach
                        </select>
                    @endif

                    <div class="rounded-2xl p-2.5" style="background-color: #efeae2;">
                        <textarea wire:model.live.debounce.400ms="mensagens.{{ $prospect->id }}" rows="4" placeholder="Escreva ou escolha a mensagem acima. Dá pra editar antes de enviar..."
                                  class="w-full resize-none rounded-xl border-0 bg-white px-3.5 py-2.5 text-[16px] leading-relaxed text-neutral-800 shadow-sm focus:outline-none focus:ring-2 focus:ring-emerald-400/40 sm:text-sm"></textarea>
                    </div>
                </div>

                {{-- Ações --}}
                <div class="flex flex-wrap items-center gap-2 border-t border-neutral-100 bg-neutral-50/70 px-5 py-3">
                    @if ($linkWhatsapp)
                        <a href="{{ $linkWhatsapp }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-[#25D366] px-4 py-2.5 text-sm font-semibold text-white transition hover:brightness-105">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" fill="currentColor" class="h-4 w-4"><path d="M16.001 3.2c-7.064 0-12.8 5.736-12.8 12.8 0 2.259.593 4.472 1.718 6.418L3.2 28.8l6.563-1.719a12.741 12.741 0 0 0 6.238 1.619h.005c7.064 0 12.8-5.736 12.8-12.8S23.07 3.2 16.001 3.2zm7.504 18.204c-.319.898-1.582 1.646-2.582 1.859-.688.145-1.586.26-4.611-.988-3.871-1.601-6.364-5.539-6.559-5.797-.187-.258-1.57-2.089-1.57-3.985s.984-2.828 1.334-3.215c.293-.321.775-.469 1.239-.469.15 0 .285.008.406.014.356.015.535.036.769.598.293.703.996 2.434 1.082 2.612.088.178.146.386.03.626-.111.242-.166.391-.328.601-.163.211-.343.469-.489.63-.163.181-.333.377-.143.699.19.322.845 1.394 1.815 2.257 1.246 1.112 2.288 1.462 2.629 1.622.336.157.535.132.732-.081.198-.213.856-.998 1.086-1.34.23-.343.459-.283.769-.169.312.114 1.973.93 2.312 1.099.34.169.567.253.649.396.083.145.083.834-.236 1.732z" /></svg>
                            Abrir WhatsApp
                        </a>
                    @else
                        <span class="px-1 text-xs text-neutral-400">Sem telefone cadastrado</span>
                    @endif
                    <button type="button" wire:click="marcarAbordado({{ $prospect->id }})" class="rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-neutral-800 ring-1 ring-neutral-200 transition hover:ring-neutral-300">
                        Marcar como abordado
                    </button>
                    <div class="ml-auto flex items-center" x-data="{ mais: false }" @click.outside="mais = false">
                        <button type="button" wire:click="adiar({{ $prospect->id }})" class="rounded-xl px-3 py-2.5 text-sm font-medium text-neutral-500 transition hover:text-neutral-900">Adiar</button>
                        <div class="relative">
                            <button type="button" @click="mais = ! mais" class="flex h-10 w-10 items-center justify-center rounded-xl text-neutral-400 transition hover:bg-neutral-100 hover:text-neutral-700" aria-label="Mais opções">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><circle cx="5" cy="12" r="1.6" /><circle cx="12" cy="12" r="1.6" /><circle cx="19" cy="12" r="1.6" /></svg>
                            </button>
                            <div x-show="mais" x-cloak x-transition class="absolute bottom-11 right-0 z-10 w-44 overflow-hidden rounded-xl bg-white py-1 shadow-xl ring-1 ring-neutral-200">
                                <button type="button" wire:click="marcarSemResposta({{ $prospect->id }})" class="block w-full px-4 py-2.5 text-left text-sm text-neutral-700 hover:bg-amber-50 hover:text-amber-800">Não respondeu</button>
                                <button type="button" wire:click="marcarRecusou({{ $prospect->id }})" class="block w-full px-4 py-2.5 text-left text-sm text-neutral-700 hover:bg-red-50 hover:text-red-700">Recusou</button>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-2xl bg-white px-6 py-14 text-center ring-1 ring-neutral-200">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-7 w-7"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                </span>
                <p class="mt-3 text-base font-bold">{{ $cidade ? "Nenhum prospect de {$cidade} na fila de hoje." : 'Fila vazia por hoje.' }}</p>
                <p class="mt-1 text-sm text-neutral-500">Que tal buscar novos locais pra abordar amanhã?</p>
                <a href="{{ route('dev.prospeccao.prospects.buscar') }}" class="mt-4 inline-flex rounded-xl bg-[#0d7a5f] px-4 py-2.5 text-sm font-semibold text-white hover:brightness-110">Buscar locais</a>
            </div>
        @endforelse
    </div>

    <div x-show="toast" x-cloak x-transition class="fixed bottom-24 left-1/2 z-[60] -translate-x-1/2 rounded-full bg-neutral-900 px-4 py-2.5 text-sm font-semibold text-white shadow-xl lg:bottom-6" x-text="toast"></div>
</div>
