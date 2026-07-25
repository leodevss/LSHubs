<div>
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.customers.index') }}" class="text-slate-500 hover:text-slate-300 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <h1 class="text-2xl font-semibold tracking-tight">Novo cliente</h1>
    </div>

    <form wire:submit="save" class="max-w-lg rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur p-5 space-y-4">
        <div>
            <label class="text-sm text-slate-400 block mb-1.5">Nome</label>
            <input type="text" wire:model="name" class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
            @error('name') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-sm text-slate-400 block mb-1.5">CPF</label>
            <input type="text" wire:model="cpf" placeholder="Somente números" class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
            @error('cpf') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-sm text-slate-400 block mb-1.5">E-mail</label>
            <input type="email" wire:model="email" class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
            @error('email') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-sm text-slate-400 block mb-1.5">Telefone</label>
            <input type="text" wire:model="phone" class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
            @error('phone') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-sm text-slate-400 block mb-1.5">Endereço</label>
            <input type="text" wire:model="addressLine" placeholder="Rua, número" class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
        </div>

        <div class="grid grid-cols-3 gap-2">
            <input type="text" wire:model="addressCity" placeholder="Cidade" class="col-span-2 rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
            <input type="text" wire:model="addressState" placeholder="UF" maxlength="2" class="rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
        </div>

        <input type="text" wire:model="addressZip" placeholder="CEP" class="w-full rounded-xl bg-black/20 ring-1 ring-white/10 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">

        <button type="submit" class="rounded-xl bg-slate-100 text-slate-950 font-medium px-5 py-2.5 text-sm hover:bg-white transition">
            Cadastrar cliente
        </button>
    </form>
</div>
