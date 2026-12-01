<div class="min-h-[85vh] flex items-center justify-center px-4">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <div class="mx-auto h-14 w-14 rounded-2xl ring-1 ring-slate-200 shadow-lg shadow-slate-900/10 flex items-center justify-center text-xl font-semibold text-white" style="background-color: #1f9e6b;">
                {{ mb_substr(\App\Support\TenantContext::current()?->name ?? '?', 0, 1) }}
            </div>
            <h1 class="mt-4 text-xl font-semibold tracking-tight">Nova senha</h1>
            <p class="mt-1 text-sm text-slate-500">Escolha uma nova senha de acesso.</p>
        </div>

        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-6">
            <form wire:submit="resetPassword" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1.5">E-mail</label>
                    <input type="email" wire:model="email" autofocus
                           class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm placeholder:text-slate-400 transition">
                    @error('email') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1.5">Nova senha</label>
                    <input type="password" wire:model="password"
                           class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm placeholder:text-slate-400 transition">
                    @error('password') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1.5">Confirmar nova senha</label>
                    <input type="password" wire:model="password_confirmation"
                           class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm placeholder:text-slate-400 transition">
                </div>
                <button type="submit" wire:loading.attr="disabled"
                        class="ardesk-shine w-full rounded-xl bg-[#1f9e6b] text-white font-semibold py-2.5 text-sm transition hover:bg-[#188a5e] active:scale-[0.98] disabled:opacity-50">
                    Redefinir senha
                </button>
            </form>
        </div>
    </div>
</div>
