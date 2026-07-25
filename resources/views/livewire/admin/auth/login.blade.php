<div class="min-h-[85vh] grid lg:grid-cols-2 items-center gap-12">
    <div class="hidden lg:block relative overflow-hidden rounded-3xl ring-1 ring-white/10 p-10 h-full"
         style="background: radial-gradient(120% 100% at 20% 0%, rgba(16,185,129,0.12) 0%, transparent 55%), radial-gradient(100% 100% at 100% 100%, rgba(56,189,248,0.10) 0%, transparent 50%);">
        <div class="ardesk-blob pointer-events-none absolute -top-16 -left-16 h-64 w-64 rounded-full blur-3xl opacity-20 bg-emerald-500"></div>
        <div class="ardesk-blob pointer-events-none absolute bottom-0 right-0 h-72 w-72 rounded-full blur-3xl opacity-15 bg-sky-500" style="animation-delay: -8s;"></div>

        <div class="relative h-full flex flex-col justify-between">
            <div class="ardesk-fade-up flex items-center gap-3">
                <div class="h-11 w-11 rounded-2xl bg-gradient-to-br from-slate-700 to-slate-900 ring-1 ring-white/10 shadow-lg shadow-black/40 flex items-center justify-center text-lg font-semibold text-slate-200">
                    {{ mb_substr(\App\Support\TenantContext::current()?->name ?? '?', 0, 1) }}
                </div>
                <span class="text-sm font-medium text-slate-400">Painel do Lojista</span>
            </div>

            <div class="ardesk-fade-up" style="animation-delay: 100ms;">
                <h1 class="text-3xl font-semibold tracking-tight text-white text-balance">{{ \App\Support\TenantContext::current()?->name }}</h1>
                <p class="mt-3 text-slate-400 max-w-sm">Clientes, ordens de serviço, cobranças e o Hub Digital da sua loja, tudo num só lugar.</p>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-center">
        <div class="w-full max-w-sm">
            <div class="text-center mb-8 lg:hidden">
                <div class="mx-auto h-14 w-14 rounded-2xl bg-gradient-to-br from-slate-700 to-slate-900 ring-1 ring-white/10 shadow-lg shadow-black/40 flex items-center justify-center text-xl font-semibold text-slate-200">
                    {{ mb_substr(\App\Support\TenantContext::current()?->name ?? '?', 0, 1) }}
                </div>
                <p class="mt-3 text-sm text-slate-500">{{ \App\Support\TenantContext::current()?->name }}</p>
            </div>

            <h1 class="hidden lg:block text-xl font-semibold tracking-tight mb-1">Entrar</h1>
            <p class="hidden lg:block text-sm text-slate-500 mb-6">Acesse o painel da sua loja.</p>

            <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 p-6 backdrop-blur">
                <form wire:submit="login" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">E-mail</label>
                        <input type="email" wire:model="email" autofocus
                               class="w-full rounded-xl bg-black/30 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm placeholder:text-slate-600 transition">
                        @error('email') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Senha</label>
                        <input type="password" wire:model="password"
                               class="w-full rounded-xl bg-black/30 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm placeholder:text-slate-600 transition">
                        @error('password') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit"
                            class="ardesk-shine w-full rounded-xl bg-slate-100 text-slate-950 font-semibold py-2.5 text-sm transition hover:bg-white active:scale-[0.98]">
                        Entrar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
