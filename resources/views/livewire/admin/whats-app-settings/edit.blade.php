<div @if ($state === 'connecting') wire:poll.3s="refreshStatus" @endif>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">WhatsApp</h1>
        <p class="text-sm text-slate-500 mt-1">Conecte um número pra enviar lembretes de cobrança automaticamente.</p>
    </div>

    <div class="max-w-lg rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5">
        @if ($state === 'open')
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-500/10 text-emerald-400">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
                <div class="flex-1">
                    <div class="text-sm font-semibold text-emerald-400">Conectado</div>
                    <div class="text-xs text-slate-500">Os lembretes de cobrança já saem por aqui.</div>
                </div>
                <button type="button" wire:click="disconnect" wire:confirm="Desconectar esse WhatsApp? Os lembretes automáticos param de sair até reconectar."
                        class="rounded-xl ring-1 ring-red-900/50 text-red-400 px-3 py-2 text-xs hover:bg-red-500/10 transition">
                    Desconectar
                </button>
            </div>
        @elseif ($state === 'connecting' && $qrCode)
            <div class="text-center">
                <p class="text-sm text-slate-400 mb-4">Abra o WhatsApp do número da loja &rarr; Aparelhos conectados &rarr; Conectar um aparelho, e escaneie:</p>
                <img src="{{ $qrCode }}" class="mx-auto w-56 h-56 rounded-xl bg-white p-2">
                <p class="text-xs text-slate-600 mt-4">Atualiza sozinho a cada poucos segundos até você escanear.</p>
            </div>
        @else
            <div class="text-center py-4">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white/5 text-slate-400 mb-3">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-6 w-6">
                        <path d="M3.75 3.5a.75.75 0 0 1 1.014-.7l16.5 6.5a.75.75 0 0 1 0 1.4l-16.5 6.5a.75.75 0 0 1-1.014-.7v-4.882l9.582-1.618-9.582-1.618V3.5Z" />
                    </svg>
                </span>
                <p class="text-sm text-slate-400 mb-4">Nenhum WhatsApp conectado ainda.</p>
                <button type="button" wire:click="connect" class="rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm hover:bg-white transition">
                    Conectar WhatsApp
                </button>
            </div>
        @endif
    </div>
</div>
