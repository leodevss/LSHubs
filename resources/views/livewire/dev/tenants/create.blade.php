@php
    $input = 'w-full rounded-xl border-0 bg-neutral-50 px-3.5 py-2.5 text-[16px] ring-1 ring-neutral-200 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400/40 sm:text-sm';
    $label = 'mb-1.5 block text-[13px] font-semibold text-neutral-800';
@endphp
<div>
    <x-dev.header title="Novo lojista" subtitle="Cria a loja e o primeiro acesso ao painel dela." :back="route('dev.tenants.index')" />

    <form wire:submit="save" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="min-w-0 space-y-4">
            <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                <div class="flex items-center gap-3 border-b border-neutral-100 px-5 py-4">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#0d7a5f] text-xs font-bold text-white">1</span>
                    <h2 class="text-[15px] font-bold">A loja</h2>
                </div>
                <div class="space-y-4 p-5">
                    <div>
                        <label class="{{ $label }}">Nome da loja</label>
                        <input type="text" wire:model="name" placeholder="Refrigeração Exemplo Ltda" class="{{ $input }}">
                        @error('name') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Endereço do Hub</label>
                        <div class="flex overflow-hidden rounded-xl ring-1 ring-neutral-200 transition focus-within:ring-2 focus-within:ring-emerald-400/40">
                            <input type="text" wire:model="subdomain" placeholder="minhaloja" autocapitalize="off" spellcheck="false" class="min-w-0 flex-1 border-0 bg-neutral-50 px-3.5 py-2.5 text-[16px] focus:bg-white focus:outline-none focus:ring-0 sm:text-sm">
                            <span class="flex items-center border-l border-neutral-200 bg-neutral-100 px-3.5 text-sm text-neutral-500">.{{ config('ardesk.base_domain') }}</span>
                        </div>
                        @error('subdomain') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1.5 text-xs text-neutral-400">Só letras minúsculas, números e hífen.</p>
                    </div>
                    <div>
                        <span class="{{ $label }}">Faixa</span>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['standard' => ['Standard', 'Com o selo "Feito com LSHubs"'], 'premium' => ['Premium', 'Sem selo, com domínio próprio']] as $tierKey => [$tierName, $tierDesc])
                                <label @class(['flex cursor-pointer items-start gap-2.5 rounded-xl p-3 ring-1 transition', 'bg-emerald-50/60 ring-emerald-300' => $planTier === $tierKey, 'ring-neutral-200 hover:ring-neutral-300' => $planTier !== $tierKey])>
                                    <input type="radio" wire:model.live="planTier" value="{{ $tierKey }}" class="mt-0.5 shrink-0">
                                    <span>
                                        <span class="block text-sm font-semibold">{{ $tierName }}</span>
                                        <span class="block text-xs text-neutral-500">{{ $tierDesc }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                <div class="flex items-center gap-3 border-b border-neutral-100 px-5 py-4">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#0d7a5f] text-xs font-bold text-white">2</span>
                    <div>
                        <h2 class="text-[15px] font-bold">Acesso do lojista</h2>
                        <p class="text-xs text-neutral-500">O lojista pode trocar tudo depois em Minha conta.</p>
                    </div>
                </div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="{{ $label }}">Nome</label>
                        <input type="text" wire:model="adminName" class="{{ $input }}">
                        @error('adminName') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">E-mail</label>
                        <input type="email" wire:model="adminEmail" class="{{ $input }}">
                        @error('adminEmail') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div x-data="{ show: false }">
                        <label class="{{ $label }}">Senha</label>
                        <div class="relative">
                            <input :type="show ? 'text' : 'password'" wire:model="adminPassword" class="{{ $input }} pr-20">
                            <button type="button" @click="show = ! show" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg px-2.5 py-1 text-xs font-semibold text-neutral-500 hover:bg-neutral-100" x-text="show ? 'Ocultar' : 'Mostrar'"></button>
                        </div>
                        @error('adminPassword') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>
        </div>

        <aside class="lg:sticky lg:top-6 lg:self-start">
            <div class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
                <p class="text-[15px] font-bold">Resumo</p>
                <dl class="mt-3 space-y-2 text-[13px]">
                    <div class="flex justify-between gap-3"><dt class="text-neutral-500">Loja</dt><dd class="truncate font-medium" x-text="$wire.name || '—'"></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-neutral-500">Teste grátis</dt><dd class="font-medium">14 dias</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-neutral-500">Faixa</dt><dd class="font-medium">{{ $planTier === 'premium' ? 'Premium' : 'Standard' }}</dd></div>
                </dl>
                <button type="submit" wire:loading.attr="disabled" wire:target="save" class="mt-5 w-full rounded-xl bg-[#0d7a5f] px-5 py-3 text-sm font-semibold text-white transition hover:brightness-110 disabled:opacity-60">
                    <span wire:loading.remove wire:target="save">Criar lojista</span>
                    <span wire:loading wire:target="save">Criando...</span>
                </button>
            </div>
        </aside>
    </form>
</div>
