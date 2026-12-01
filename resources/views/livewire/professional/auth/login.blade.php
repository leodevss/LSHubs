<div class="min-h-[85vh] flex items-center justify-center px-4">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <div class="mx-auto h-14 w-14 rounded-2xl ring-1 ring-slate-200 shadow-lg shadow-slate-900/10 flex items-center justify-center text-xl font-semibold text-white" style="background-color: #1f9e6b;">
                {{ mb_substr(\App\Support\TenantContext::current()?->name ?? '?', 0, 1) }}
            </div>
            <h1 class="mt-4 text-xl font-semibold tracking-tight">Minha Agenda</h1>
            <p class="mt-1 text-sm text-slate-500">{{ \App\Support\TenantContext::current()?->name }}</p>
        </div>

        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-6">
            <form wire:submit="login" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1.5">E-mail</label>
                    <input type="email" wire:model="email" autofocus
                           class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm placeholder:text-slate-400 transition">
                    @error('email') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-medium text-slate-500">Senha</label>
                        <a href="{{ route('professional.password.request') }}" wire:navigate class="text-xs text-slate-500 hover:text-slate-700 transition">Esqueci minha senha</a>
                    </div>
                    <input type="password" wire:model="password"
                           class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm placeholder:text-slate-400 transition">
                    @error('password') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <button type="submit"
                        class="ardesk-shine w-full rounded-xl bg-[#1f9e6b] text-white font-semibold py-2.5 text-sm transition hover:bg-[#188a5e] active:scale-[0.98]">
                    Entrar
                </button>
            </form>
        </div>
    </div>
</div>
