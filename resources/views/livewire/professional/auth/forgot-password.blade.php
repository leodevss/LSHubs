<div class="min-h-[85vh] flex items-center justify-center px-4">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <div class="mx-auto h-14 w-14 rounded-2xl ring-1 ring-slate-200 shadow-lg shadow-slate-900/10 flex items-center justify-center text-xl font-semibold text-white" style="background-color: #1f9e6b;">
                {{ mb_substr(\App\Support\TenantContext::current()?->name ?? '?', 0, 1) }}
            </div>
            <h1 class="mt-4 text-xl font-semibold tracking-tight">Esqueci minha senha</h1>
            <p class="mt-1 text-sm text-slate-500">Informe seu e-mail de acesso à agenda.</p>
        </div>

        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-6">
            @if ($sent)
                <div class="text-center">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full mb-3 bg-emerald-400/15 text-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </span>
                    <p class="text-sm text-slate-700">Se esse e-mail tiver uma conta aqui, mandamos um link de redefinição.</p>
                    <a href="{{ route('professional.login') }}" wire:navigate class="inline-block mt-4 text-xs text-slate-500 hover:text-slate-700 transition">&larr; Voltar pro login</a>
                </div>
            @else
                <form wire:submit="send" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1.5">E-mail</label>
                        <input type="email" wire:model="email" autofocus
                               class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm placeholder:text-slate-400 transition">
                        @error('email') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" wire:loading.attr="disabled"
                            class="ardesk-shine w-full rounded-xl bg-[#1f9e6b] text-white font-semibold py-2.5 text-sm transition hover:bg-[#188a5e] active:scale-[0.98] disabled:opacity-50">
                        Enviar link
                    </button>
                    <a href="{{ route('professional.login') }}" wire:navigate class="block text-center text-xs text-slate-500 hover:text-slate-700 transition">&larr; Voltar pro login</a>
                </form>
            @endif
        </div>
    </div>
</div>
