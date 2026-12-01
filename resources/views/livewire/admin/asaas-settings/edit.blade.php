@php
    $input = 'w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 border-0 focus:bg-white focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-[16px] sm:text-sm transition';
    $label = 'block text-[13px] font-semibold text-neutral-800 mb-1.5';
    $hint = 'text-xs text-neutral-400 mt-1.5';
    $card = 'rounded-2xl bg-white ring-1 ring-neutral-200';
@endphp
<div>
    @include('livewire.admin.settings._tabs')

    @include('livewire.admin.settings._header', [
        'icon' => 'coin',
        'title' => 'Asaas',
        'subtitle' => 'PIX e boleto de verdade, com baixa automática quando o cliente paga.',
        'status' => $hasExistingKey ? [$savedEnvironment === 'production' ? 'Conectado · produção' : 'Conectado · modo teste', 'ok'] : ['Falta conectar', 'warn'],
    ])

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="min-w-0 space-y-4">
            <form wire:submit="save" class="space-y-4">
                {{-- Conexão --}}
                <section class="{{ $card }}">
                    <div class="border-b border-neutral-100 px-5 py-4">
                        <h2 class="text-[15px] font-semibold">Conexão com a sua conta</h2>
                        <p class="text-xs text-slate-500 mt-0.5">A chave fica guardada com segurança e nunca volta pra tela.</p>
                    </div>
                    <div class="space-y-5 p-5">
                        <div>
                            <span class="{{ $label }}">Ambiente</span>
                            <div class="grid gap-2 sm:grid-cols-2">
                                <label @class(['flex cursor-pointer items-start gap-3 rounded-xl p-3.5 ring-1 transition', 'bg-sky-50/60 ring-sky-300' => $environment === 'sandbox', 'ring-neutral-200 hover:ring-neutral-300' => $environment !== 'sandbox'])>
                                    <input type="radio" wire:model.live="environment" value="sandbox" class="mt-0.5 shrink-0">
                                    <span>
                                        <span class="block text-sm font-semibold">Modo teste</span>
                                        <span class="block text-xs text-slate-500">Sandbox, sem dinheiro real. Bom pra começar.</span>
                                    </span>
                                </label>
                                <label @class(['flex cursor-pointer items-start gap-3 rounded-xl p-3.5 ring-1 transition', 'bg-emerald-50/60 ring-emerald-300' => $environment === 'production', 'ring-neutral-200 hover:ring-neutral-300' => $environment !== 'production'])>
                                    <input type="radio" wire:model.live="environment" value="production" class="mt-0.5 shrink-0">
                                    <span>
                                        <span class="block text-sm font-semibold">Produção</span>
                                        <span class="block text-xs text-slate-500">Cobranças reais, o dinheiro cai na sua conta.</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div x-data="{ show: false }">
                            <label class="{{ $label }}">Chave de API</label>
                            @if ($hasExistingKey)
                                <div class="mb-2 flex items-center gap-2 rounded-xl bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800 ring-1 ring-emerald-200">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                                    Chave salva. Só cole uma nova se quiser trocar.
                                </div>
                            @endif
                            <div class="relative">
                                <input :type="show ? 'text' : 'password'" wire:model="apiKey" autocomplete="off"
                                       placeholder="{{ $hasExistingKey ? 'Cole uma nova chave pra trocar' : 'Cole a chave aqui (começa com $aact_)' }}"
                                       class="{{ $input }} pr-20 font-mono">
                                <button type="button" @click="show = ! show" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg px-2.5 py-1 text-xs font-semibold text-slate-500 hover:bg-neutral-100" x-text="show ? 'Ocultar' : 'Mostrar'"></button>
                            </div>
                            @error('apiKey') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                            <p class="{{ $hint }}">No Asaas: <b class="font-semibold text-neutral-500">Integrações → Chaves de API</b>.</p>
                        </div>
                    </div>
                </section>

                {{-- Juros e multa --}}
                <section class="{{ $card }}">
                    <div class="border-b border-neutral-100 px-5 py-4">
                        <h2 class="text-[15px] font-semibold">Juros e multa por atraso</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Deixe em branco pra não cobrar nada a mais quando o cliente atrasar.</p>
                    </div>
                    <div class="grid gap-4 p-5 sm:grid-cols-2">
                        <div>
                            <label class="{{ $label }}">Multa</label>
                            <div class="relative">
                                <input type="text" inputmode="decimal" wire:model="lateFinePercentage" placeholder="2,00" class="{{ $input }} pr-9">
                                <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400">%</span>
                            </div>
                            @error('lateFinePercentage') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                            <p class="{{ $hint }}">Cobrada uma vez. O limite legal é 2%.</p>
                        </div>
                        <div>
                            <label class="{{ $label }}">Juros ao mês</label>
                            <div class="relative">
                                <input type="text" inputmode="decimal" wire:model="lateInterestPercentage" placeholder="1,00" class="{{ $input }} pr-9">
                                <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400">%</span>
                            </div>
                            @error('lateInterestPercentage') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                            <p class="{{ $hint }}">Proporcional aos dias de atraso.</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 rounded-b-2xl border-t border-neutral-100 bg-neutral-50/70 px-5 py-3.5">
                        <button type="submit" wire:loading.attr="disabled" wire:target="save" class="rounded-xl px-5 py-2.5 text-sm font-semibold text-white transition hover:brightness-110 disabled:opacity-50" style="background-color: #0d7a5f;">
                            <span wire:loading.remove wire:target="save">Salvar</span>
                            <span wire:loading wire:target="save">Salvando...</span>
                        </button>
                        <button type="button" wire:click="testConnection" wire:loading.attr="disabled" wire:target="testConnection" class="rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-neutral-700 ring-1 ring-neutral-200 transition hover:ring-neutral-300">
                            <span wire:loading.remove wire:target="testConnection">Testar conexão</span>
                            <span wire:loading wire:target="testConnection">Testando...</span>
                        </button>
                        <span x-data="{ shown: false }" x-on:asaas-saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak x-transition class="text-sm font-medium text-emerald-700">Salvo!</span>
                    </div>
                    @if ($connectionResult)
                        <div @class(['flex items-start gap-2 rounded-b-2xl border-t px-5 py-3 text-sm', 'border-emerald-100 bg-emerald-50 text-emerald-800' => $connectionOk, 'border-red-100 bg-red-50 text-red-700' => ! $connectionOk])>
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $connectionOk ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                            {{ $connectionResult }}
                        </div>
                    @endif
                </section>
            </form>

            {{-- Webhook --}}
            <section class="{{ $card }}" x-data="{ copied: null, copy(v, k) { navigator.clipboard.writeText(v); this.copied = k; setTimeout(() => this.copied = null, 1500); } }">
                <div class="border-b border-neutral-100 px-5 py-4">
                    <h2 class="text-[15px] font-semibold">Baixa automática</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Cadastre no Asaas em <b class="font-semibold">Integrações → Webhooks</b> e a cobrança vira "paga" sozinha quando o cliente pagar.</p>
                </div>
                <div class="space-y-4 p-5">
                    <div>
                        <span class="{{ $label }}">URL do webhook</span>
                        <div class="flex gap-2">
                            <input type="text" readonly value="{{ $webhookUrl }}" onclick="this.select()" class="{{ $input }} min-w-0 font-mono text-xs sm:text-xs">
                            <button type="button" @click="copy(@js($webhookUrl), 'url')" class="shrink-0 rounded-xl px-3.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200 hover:bg-emerald-50" x-text="copied === 'url' ? 'Copiado!' : 'Copiar'"></button>
                        </div>
                    </div>
                    <div>
                        <span class="{{ $label }}">Token de autenticação</span>
                        @if ($webhookToken)
                            <div class="flex gap-2">
                                <input type="text" readonly value="{{ $webhookToken }}" onclick="this.select()" class="{{ $input }} min-w-0 font-mono text-xs sm:text-xs">
                                <button type="button" @click="copy(@js($webhookToken), 'token')" class="shrink-0 rounded-xl px-3.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200 hover:bg-emerald-50" x-text="copied === 'token' ? 'Copiado!' : 'Copiar'"></button>
                            </div>
                        @else
                            <p class="rounded-xl bg-neutral-50 px-3.5 py-2.5 text-xs text-slate-500 ring-1 ring-neutral-200">É gerado sozinho quando você salvar a conexão acima.</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="generateWebhookToken" wire:confirm="Gerar um novo token? Você vai precisar atualizar no Asaas também."
                                class="text-xs font-semibold text-amber-700 hover:text-amber-900">Gerar novo token</button>
                        <span x-data="{ shown: false }" x-on:webhook-token-generated.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-xs text-emerald-700">Gerado!</span>
                    </div>
                </div>
            </section>
        </div>

        <aside class="space-y-4">
            @include('livewire.admin.settings._tip', ['title' => 'Como conectar', 'items' => [
                'Crie sua conta grátis em <b>asaas.com</b> e envie os documentos.',
                'Em <b>Integrações → Chaves de API</b>, gere a chave e cole aqui.',
                'Salve e toque em <b>Testar conexão</b>.',
                'Cadastre o webhook ao lado pra baixa automática.',
            ]])
            @include('livewire.admin.settings._tip', ['title' => 'Bom saber', 'items' => [
                'Comece no <b>modo teste</b> e só mude pra produção depois de testar uma cobrança.',
                'Chave de teste e de produção são diferentes: troque a chave junto com o ambiente.',
            ]])
        </aside>
    </div>
</div>
