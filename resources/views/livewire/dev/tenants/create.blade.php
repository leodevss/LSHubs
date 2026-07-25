<div>
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('dev.tenants.index') }}" class="text-slate-500 hover:text-slate-300 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <h1 class="text-2xl font-semibold tracking-tight">Novo lojista</h1>
    </div>

    <form wire:submit="save" class="max-w-lg space-y-4">
        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5 space-y-4">
            <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Loja</h2>

            <div>
                <label class="text-sm text-slate-400 block mb-1.5">Nome da loja</label>
                <input type="text" wire:model="name" placeholder="Refrigeração Exemplo Ltda"
                       class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                @error('name') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="text-sm text-slate-400 block mb-1.5">Subdomínio</label>
                <div class="flex items-center rounded-xl ring-1 ring-white/10 focus-within:ring-emerald-400/40 overflow-hidden transition">
                    <input type="text" wire:model="subdomain" placeholder="minhaloja"
                           class="flex-1 bg-black/20 focus:outline-none px-3.5 py-2.5 text-sm">
                    <span class="px-3.5 py-2.5 text-sm text-slate-500 bg-black/30 border-l border-white/10">.{{ config('ardesk.base_domain') }}</span>
                </div>
                @error('subdomain') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="text-sm text-slate-400 block mb-1.5">Plano</label>
                <select wire:model="planTier" class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 px-3.5 py-2.5 text-sm">
                    <option value="standard">Standard</option>
                    <option value="premium">Premium</option>
                </select>
            </div>
        </div>

        <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5 space-y-4">
            <div>
                <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Login do lojista</h2>
                <p class="text-xs text-slate-600 mt-1">Cria o primeiro acesso ao painel Admin. O lojista pode trocar tudo depois em Minha Conta.</p>
            </div>

            <div>
                <label class="text-sm text-slate-400 block mb-1.5">Nome</label>
                <input type="text" wire:model="adminName"
                       class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                @error('adminName') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="text-sm text-slate-400 block mb-1.5">E-mail</label>
                <input type="email" wire:model="adminEmail"
                       class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                @error('adminEmail') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="text-sm text-slate-400 block mb-1.5">Senha</label>
                <input type="password" wire:model="adminPassword"
                       class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                @error('adminPassword') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
            </div>
        </div>

        <button type="submit" class="rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm hover:bg-white transition">
            Criar lojista
        </button>
    </form>
</div>
