@php
    $input = 'w-full rounded-xl border-0 bg-neutral-50 px-3.5 py-2.5 text-[16px] ring-1 ring-neutral-200 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400/40 sm:text-sm';
    $label = 'mb-1.5 block text-[13px] font-semibold text-neutral-800';
    $cores = ['novo' => '#0ea5e9', 'abordado' => '#64748b', 'respondeu' => '#06b6d4', 'interessado' => '#f59e0b', 'negociando' => '#8b5cf6', 'fechado' => '#10b981', 'recusou' => '#f43f5e', 'sem_resposta' => '#94a3b8'];
    $temps = ['frio' => ['❄️', 'bg-sky-50 text-sky-700 ring-sky-300'], 'morno' => ['☀️', 'bg-amber-50 text-amber-800 ring-amber-300'], 'quente' => ['🔥', 'bg-red-50 text-red-700 ring-red-300']];
@endphp
<div x-data="{ toast: false }" x-on:prospect-saved.window="toast = true; setTimeout(() => toast = false, 2000)">
    <x-dev.header :title="$prospect->nome_negocio" :subtitle="\App\Models\Prospect::segmentos()[$prospect->segmento].' · '.($prospect->cidade ?: 'cidade não informada')" :back="route('dev.prospeccao.prospects.index')">
        @if ($prospect->linkInstagram())
            <a href="{{ $prospect->linkInstagram() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-white transition hover:brightness-110" style="background: linear-gradient(45deg, #f59e0b, #ec4899, #8b5cf6);">Instagram</a>
        @endif
        @if ($prospect->linkWhatsapp())
            <a href="{{ $prospect->linkWhatsapp() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl bg-[#25D366] px-3.5 py-2.5 text-sm font-semibold text-white transition hover:brightness-105">WhatsApp</a>
        @endif
    </x-dev.header>

    {{-- Etapa --}}
    <section class="mb-4 rounded-2xl bg-white p-4 ring-1 ring-neutral-200 sm:p-5">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-[15px] font-bold">Etapa</h2>
            <span x-show="toast" x-cloak x-transition class="text-sm font-semibold text-emerald-700">Salvo!</span>
        </div>
        <div class="-mx-1 flex gap-1.5 overflow-x-auto px-1 pb-1 [scrollbar-width:none]">
            @foreach (\App\Models\Prospect::statuses() as $value => $statusLabel)
                @php
                    $on = $prospect->status === $value;
                @endphp
                <button type="button" wire:click="mudarStatus('{{ $value }}')" wire:loading.attr="disabled"
                        @class(['flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-2 text-[13px] font-semibold ring-1 transition',
                                'text-white shadow-sm' => $on,
                                'bg-white text-neutral-600 ring-neutral-200 hover:ring-neutral-300' => ! $on])
                        @if ($on) style="background-color: {{ $cores[$value] ?? '#64748b' }}; --tw-ring-color: {{ $cores[$value] ?? '#64748b' }};" @endif>
                    @unless ($on)
                        <span class="h-2 w-2 rounded-full" style="background-color: {{ $cores[$value] ?? '#64748b' }};"></span>
                    @endunless
                    {{ $statusLabel }}
                </button>
            @endforeach
        </div>
        @error('novoStatus') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror

        <div class="mt-4 grid gap-4 border-t border-neutral-100 pt-4 sm:grid-cols-2">
            <div>
                <p class="mb-2 text-[13px] font-semibold text-neutral-800">Temperatura</p>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (\App\Models\Prospect::temperaturas() as $value => $tempLabel)
                        <button type="button" wire:click="definirTemperatura('{{ $value }}')"
                                @class(['rounded-xl px-3 py-2.5 text-sm font-semibold ring-1 transition',
                                        ($temps[$value][1] ?? '') => $prospect->temperatura === $value,
                                        'bg-white text-neutral-500 ring-neutral-200 hover:ring-neutral-300' => $prospect->temperatura !== $value])>
                            {{ $temps[$value][0] ?? '' }} {{ $tempLabel }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div>
                <p class="mb-2 text-[13px] font-semibold text-neutral-800">
                    Próximo follow-up
                    @if ($prospect->data_proximo_followup)
                        <span @class(['ml-1 font-semibold', 'text-amber-600' => $prospect->followupVencido(), 'text-neutral-400' => ! $prospect->followupVencido()])>· {{ $prospect->data_proximo_followup->format('d/m/Y') }}</span>
                    @endif
                </p>
                <div class="flex gap-2">
                    <input type="date" wire:model="proximoFollowup" class="{{ $input }} min-w-0">
                    <button type="button" wire:click="salvarFollowup" class="shrink-0 rounded-xl bg-[#0d7a5f] px-4 text-sm font-semibold text-white transition hover:brightness-110">Agendar</button>
                </div>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach ([1 => 'Amanhã', 3 => 'Em 3 dias', 7 => 'Em 1 semana'] as $dias => $atalho)
                        <button type="button" wire:click="followupEm({{ $dias }})" class="rounded-full bg-neutral-50 px-3 py-1 text-xs font-semibold text-neutral-600 ring-1 ring-neutral-200 transition hover:bg-emerald-50 hover:text-emerald-700 hover:ring-emerald-200">{{ $atalho }}</button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        {{-- Conversa --}}
        <section class="flex flex-col overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
            <div class="flex items-center justify-between border-b border-neutral-100 px-5 py-4">
                <h2 class="text-[15px] font-bold">Histórico</h2>
                <span class="text-xs text-neutral-400">{{ $interacoes->count() }} {{ $interacoes->count() === 1 ? 'interação' : 'interações' }}</span>
            </div>
            <div class="max-h-[28rem] flex-1 space-y-2.5 overflow-y-auto p-4" style="background-color: #f6f3ee;">
                @forelse ($interacoes->sortBy('data') as $interacao)
                    @php
                        $enviada = $interacao->direcao === 'enviada';
                    @endphp
                    <div @class(['flex', 'justify-end' => $enviada])>
                        <div @class(['max-w-[85%] rounded-2xl px-3.5 py-2 shadow-sm', 'rounded-br-md bg-[#d9fdd3]' => $enviada, 'rounded-bl-md bg-white' => ! $enviada])>
                            <p class="text-[11px] font-bold {{ $enviada ? 'text-emerald-800' : 'text-sky-700' }}">{{ \App\Models\Interacao::canais()[$interacao->canal] }} · {{ \App\Models\Interacao::direcoes()[$interacao->direcao] }}</p>
                            @if ($interacao->conteudo)
                                <p class="mt-0.5 whitespace-pre-line text-sm text-neutral-800">{{ $interacao->conteudo }}</p>
                            @endif
                            <p class="mt-1 text-right text-[10.5px] text-neutral-500">{{ $interacao->data->format('d/m/Y H:i') }}</p>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-sm text-neutral-500">Nenhuma interação registrada ainda.</div>
                @endforelse
            </div>
            <form wire:submit="registrarInteracao" class="space-y-2 border-t border-neutral-100 p-4">
                <div class="grid grid-cols-2 gap-2">
                    <select wire:model="novaInteracaoCanal" class="{{ $input }}">
                        @foreach (\App\Models\Interacao::canais() as $value => $canalLabel)
                            <option value="{{ $value }}">{{ $canalLabel }}</option>
                        @endforeach
                    </select>
                    <select wire:model="novaInteracaoDirecao" class="{{ $input }}">
                        @foreach (\App\Models\Interacao::direcoes() as $value => $direcaoLabel)
                            <option value="{{ $value }}">{{ $direcaoLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <textarea wire:model="novaInteracaoConteudo" rows="2" placeholder="O que foi dito..." class="{{ $input }} resize-none"></textarea>
                    <button type="submit" class="shrink-0 self-end rounded-xl bg-[#0d7a5f] px-4 py-2.5 text-sm font-semibold text-white transition hover:brightness-110">Registrar</button>
                </div>
            </form>
        </section>

        {{-- Dados --}}
        <form wire:submit="salvarDados" class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
            <div class="border-b border-neutral-100 px-5 py-4">
                <h2 class="text-[15px] font-bold">Dados</h2>
            </div>
            <div class="space-y-4 p-5">
                <div>
                    <label class="{{ $label }}">Nome do negócio</label>
                    <input type="text" wire:model="nomeNegocio" class="{{ $input }}">
                    @error('nomeNegocio') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="{{ $label }}">Segmento</label>
                        <select wire:model="segmento" class="{{ $input }}">
                            @foreach (\App\Models\Prospect::segmentos() as $value => $segLabel)
                                <option value="{{ $value }}">{{ $segLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $label }}">Cidade</label>
                        <input type="text" wire:model="cidade" class="{{ $input }}">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="{{ $label }}">WhatsApp</label>
                        <input type="text" inputmode="tel" wire:model="telefoneWhatsapp" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Instagram</label>
                        <input type="text" wire:model="instagramHandle" placeholder="@perfil" class="{{ $input }}">
                    </div>
                </div>
                <div>
                    <label class="{{ $label }}">Link da bio atual</label>
                    <input type="text" wire:model="linkBioAtual" class="{{ $input }}">
                    @error('linkBioAtual') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    <label class="mt-2 flex items-center gap-2.5">
                        <input type="checkbox" wire:model="usaLinktree" class="rounded">
                        <span class="text-sm text-neutral-700">Usa Linktree ou similar</span>
                    </label>
                </div>
                <div>
                    <label class="{{ $label }}">Gancho</label>
                    <div class="flex overflow-hidden rounded-xl ring-1 ring-neutral-200 focus-within:ring-2 focus-within:ring-emerald-400/40">
                        <span class="flex items-center whitespace-nowrap border-r border-neutral-200 bg-amber-50 px-3 text-xs font-semibold text-amber-800">Reparei que...</span>
                        <input type="text" wire:model="gancho" placeholder="vocês são bem ativos no Instagram e entendem de tecnologia" class="min-w-0 flex-1 border-0 bg-neutral-50 px-3.5 py-2.5 text-[16px] focus:bg-white focus:outline-none focus:ring-0 sm:text-sm">
                    </div>
                    <p class="mt-1.5 text-xs text-neutral-400">Escreva como continuação de "Reparei que..." — uma frase completa, não palavras soltas.</p>
                </div>
                <div>
                    <label class="{{ $label }}">Observações</label>
                    <textarea wire:model="observacoes" rows="3" class="{{ $input }}"></textarea>
                </div>
            </div>
            <div class="flex items-center justify-between gap-3 border-t border-neutral-100 bg-neutral-50/70 px-5 py-3.5">
                <button type="submit" class="rounded-xl bg-[#0d7a5f] px-5 py-2.5 text-sm font-semibold text-white transition hover:brightness-110">Salvar dados</button>
                <button type="button" wire:click="excluir"
                        wire:confirm="Excluir {{ $prospect->nome_negocio }}? Isso apaga o prospect e todo o histórico de interações, sem volta."
                        class="text-xs font-semibold text-red-600 hover:text-red-700">Excluir prospect</button>
            </div>
        </form>
    </div>
</div>
