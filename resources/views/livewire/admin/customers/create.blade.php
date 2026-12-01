<div>
    <div class="mb-6 flex items-center gap-4">
        <a href="{{ route('admin.customers.index') }}" class="text-neutral-500 hover:text-neutral-700 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <h1 class="text-2xl font-semibold tracking-tight">Novo cliente</h1>
    </div>

    <form wire:submit="save" class="max-w-lg space-y-4">
        <div class="rounded-2xl bg-white border border-neutral-200/70 shadow-sm p-5">
            <div class="flex items-center gap-2.5 mb-4">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                </span>
                <h2 class="text-sm font-semibold">Dados do cliente</h2>
            </div>

            <div class="space-y-3.5">
                <div>
                    <label class="text-xs text-neutral-500 block mb-1.5">Nome</label>
                    <input type="text" wire:model="name" class="w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('name') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="text-xs text-neutral-500 block mb-1.5">CPF</label>
                    <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="cpf" placeholder="000.000.000-00" class="w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                    @error('cpf') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs text-neutral-500 block mb-1.5">E-mail</label>
                        <input type="email" wire:model="email" class="w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                        @error('email') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-xs text-neutral-500 block mb-1.5">Telefone</label>
                        <input type="text" wire:model="phone" placeholder="(00) 00000-0000" class="w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition">
                        @error('phone') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-2xl bg-white border border-neutral-200/70 shadow-sm p-5">
            <div class="flex items-center gap-2.5 mb-1">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 10.5-7.5 10.5s-7.5-3.358-7.5-10.5a7.5 7.5 0 1 1 15 0Z" />
                    </svg>
                </span>
                <h2 class="text-sm font-semibold">Endereço</h2>
            </div>
            <p class="text-xs text-neutral-400 mb-4 ml-[42px]">Opcional aqui, mas número e bairro completos são necessários pra poder enviar uma cobrança atrasada pro Serasa depois.</p>

            <div class="space-y-3">
                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="text-xs text-neutral-500 block mb-1">Rua</label>
                        <input type="text" wire:model="addressLine" placeholder="Rua Exemplo" class="w-full rounded-lg bg-neutral-50 ring-1 ring-neutral-200 px-2.5 py-1.5 text-sm">
                        @error('addressLine') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-xs text-neutral-500 block mb-1">Número</label>
                        <input type="text" wire:model="addressNumber" class="w-full rounded-lg bg-neutral-50 ring-1 ring-neutral-200 px-2.5 py-1.5 text-sm">
                        @error('addressNumber') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="text-xs text-neutral-500 block mb-1">Complemento</label>
                    <input type="text" wire:model="complemento" placeholder="Apto, bloco, sala... (opcional)" class="w-full rounded-lg bg-neutral-50 ring-1 ring-neutral-200 px-2.5 py-1.5 text-sm">
                    @error('complemento') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="text-xs text-neutral-500 block mb-1">Bairro</label>
                        <input type="text" wire:model="addressNeighborhood" class="w-full rounded-lg bg-neutral-50 ring-1 ring-neutral-200 px-2.5 py-1.5 text-sm">
                        @error('addressNeighborhood') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-xs text-neutral-500 block mb-1">CEP</label>
                        <input type="text" wire:model="addressZip" class="w-full rounded-lg bg-neutral-50 ring-1 ring-neutral-200 px-2.5 py-1.5 text-sm">
                        @error('addressZip') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="text-xs text-neutral-500 block mb-1">Cidade</label>
                        <input type="text" wire:model="addressCity" class="w-full rounded-lg bg-neutral-50 ring-1 ring-neutral-200 px-2.5 py-1.5 text-sm">
                        @error('addressCity') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-xs text-neutral-500 block mb-1">UF</label>
                        <input type="text" wire:model="addressState" maxlength="2" class="w-full rounded-lg bg-neutral-50 ring-1 ring-neutral-200 px-2.5 py-1.5 text-sm">
                        @error('addressState') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" wire:loading.attr="disabled" wire:target="save"
                class="rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-[#188a5e] transition">
            <span wire:loading.remove wire:target="save">Cadastrar cliente</span>
            <span wire:loading wire:target="save">Cadastrando...</span>
        </button>
    </form>
</div>
