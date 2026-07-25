<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Asaas</h1>
        <p class="text-sm text-slate-500 mt-1">Conecta suas cobranças com o Asaas: boleto/PIX de verdade e baixa automática quando o cliente pagar.</p>
    </div>

    <div class="max-w-lg space-y-4">
        <form wire:submit="save" class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5 space-y-4">
            <div>
                <label class="text-sm text-slate-400 block mb-1.5">Ambiente</label>
                <select wire:model="environment" class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 px-3.5 py-2.5 text-sm">
                    <option value="sandbox">Sandbox (teste, sem dinheiro real)</option>
                    <option value="production">Produção (cobranças reais)</option>
                </select>
                <p class="text-xs text-slate-600 mt-1.5">Comece no sandbox. Só mude pra produção depois de testar tudo e ter os documentos aprovados no Asaas.</p>
            </div>

            <div>
                <label class="text-sm text-slate-400 block mb-1.5">Chave de API (access token)</label>
                <input type="password" wire:model="apiKey"
                       placeholder="{{ $hasExistingKey ? '•••••••••••••••• (já configurada — cole uma nova pra trocar)' : 'Cole a chave aqui (começa com $aact_)' }}"
                       class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition font-mono">
                @error('apiKey') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                <p class="text-xs text-slate-600 mt-1.5">Encontrada em: no Asaas, vá em Integrações → Chaves de API.</p>
            </div>

            <div class="pt-1 border-t border-white/5">
                <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mt-3 mb-3">Juros e multa por atraso</h2>
                <p class="text-xs text-slate-600 mb-3">Deixe em branco pra não cobrar nada extra quando o cliente atrasar.</p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-sm text-slate-400 block mb-1.5">Multa (%)</label>
                        <input type="text" wire:model="lateFinePercentage" placeholder="2.00"
                               class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                        @error('lateFinePercentage') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        <p class="text-xs text-slate-600 mt-1.5">Única vez, limite legal 2%.</p>
                    </div>
                    <div>
                        <label class="text-sm text-slate-400 block mb-1.5">Juros ao mês (%)</label>
                        <input type="text" wire:model="lateInterestPercentage" placeholder="1.00"
                               class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                        @error('lateInterestPercentage') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                        <p class="text-xs text-slate-600 mt-1.5">Proporcional aos dias de atraso.</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-1">
                <button type="submit" class="rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm hover:bg-white transition">
                    Salvar
                </button>
                <span x-data="{ shown: false }" x-on:asaas-saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm text-emerald-400">Salvo!</span>
            </div>
        </form>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <h2 class="text-sm font-semibold mb-3">Testar conexão</h2>
            <button type="button" wire:click="testConnection" class="rounded-xl ring-1 ring-white/15 px-4 py-2 text-sm hover:bg-white/5 transition">
                Testar agora
            </button>
            @if ($connectionResult)
                <p @class([
                    'text-sm mt-3' => true,
                    'text-emerald-400' => $connectionOk,
                    'text-red-400' => ! $connectionOk,
                ])>{{ $connectionResult }}</p>
            @endif
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
            <h2 class="text-sm font-semibold mb-1">Webhook (baixa automática)</h2>
            <p class="text-xs text-slate-500 mb-3">Cadastre isso no Asaas em Integrações → Webhooks, pra cobrança marcar como paga sozinha quando o cliente pagar.</p>

            <label class="text-xs text-slate-400 block mb-1">URL do webhook</label>
            <input type="text" readonly value="{{ $webhookUrl }}" onclick="this.select()"
                   class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-xs font-mono mb-3">

            <label class="text-xs text-slate-400 block mb-1">Token de autenticação</label>
            @if ($webhookToken)
                <input type="text" readonly value="{{ $webhookToken }}" onclick="this.select()"
                       class="w-full rounded-lg bg-black/20 ring-1 ring-white/10 px-2.5 py-1.5 text-xs font-mono mb-2">
            @else
                <p class="text-xs text-slate-600 mb-2">Gerado automaticamente ao salvar a configuração acima.</p>
            @endif
            <button type="button" wire:click="generateWebhookToken" wire:confirm="Gerar um novo token? Você vai precisar atualizar no Asaas também."
                    class="text-xs text-amber-400 hover:text-amber-300 transition">
                Gerar novo token
            </button>
            <span x-data="{ shown: false }" x-on:webhook-token-generated.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-xs text-emerald-400 ml-2">Gerado!</span>
        </div>
    </div>
</div>
