<div class="min-h-[85vh] flex items-center justify-center px-4">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <div class="mx-auto h-14 w-14 rounded-2xl bg-gradient-to-br from-slate-700 to-slate-900 ring-1 ring-white/10 shadow-lg shadow-black/40 flex items-center justify-center text-xl font-semibold text-slate-200">
                L
            </div>
            <h1 class="mt-4 text-xl font-semibold tracking-tight">Painel LewSoft</h1>
            <p class="mt-1 text-sm text-slate-500">Acesso restrito à equipe LewSoft</p>
        </div>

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
                        class="w-full rounded-xl bg-slate-100 text-slate-950 font-semibold py-2.5 text-sm transition hover:bg-white active:scale-[0.98]">
                    Entrar
                </button>
            </form>
        </div>
    </div>
</div>
