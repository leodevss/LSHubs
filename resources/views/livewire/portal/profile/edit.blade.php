<div class="mt-4" x-data="{ editing: false }" x-on:profile-saved.window="editing = false">
    <h1 class="ardesk-fade-up text-lg font-medium mb-6">Minha Conta</h1>

    <div class="ardesk-fade-up flex items-center gap-4 mb-6" style="animation-delay: 60ms;">
        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full text-xl font-semibold"
             style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
            {{ mb_substr($customer->name, 0, 1) }}
        </div>
        <div>
            <div class="text-base font-semibold">{{ $customer->name }}</div>
            <div class="text-xs opacity-60 mt-0.5">CPF {{ $customer->formattedCpf() }}</div>
        </div>
    </div>

    <div x-show="!editing" class="ardesk-fade-up rounded-2xl overflow-hidden backdrop-blur" style="animation-delay: 120ms; box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
        <div class="px-4 py-3.5 border-b" style="border-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent);">
            <div class="text-xs opacity-50">E-mail</div>
            <div class="text-sm mt-0.5">{{ $customer->email ?: 'Não informado' }}</div>
        </div>
        <div class="px-4 py-3.5 border-b" style="border-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent);">
            <div class="text-xs opacity-50">Telefone</div>
            <div class="text-sm mt-0.5">{{ $customer->phone ?: 'Não informado' }}</div>
        </div>
        <div class="px-4 py-3.5">
            <div class="text-xs opacity-50">Endereço</div>
            <div class="text-sm mt-0.5">
                @if ($customer->address_line)
                    {{ $customer->address_line }}@if($customer->address_city), {{ $customer->address_city }}@endif@if($customer->address_state)/{{ $customer->address_state }}@endif
                @else
                    Não informado
                @endif
            </div>
        </div>
        <button type="button" @click="editing = true"
                style="color: {{ $theme['button'] }};"
                class="ardesk-shine w-full flex items-center justify-center gap-2 py-3.5 text-sm font-medium transition hover:brightness-110"
                >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
            </svg>
            Editar informações
        </button>
    </div>

    <form wire:submit="save" x-show="editing" x-cloak
          x-transition:enter="transition ease-out duration-200"
          x-transition:enter-start="opacity-0 -translate-y-1"
          x-transition:enter-end="opacity-100 translate-y-0"
          class="space-y-4">
        <div>
            <label class="text-xs opacity-60 block mb-1.5">Nome</label>
            <input type="text" wire:model="name"
                   class="w-full rounded-xl bg-black/20 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
            @error('name') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-xs opacity-60 block mb-1.5">E-mail</label>
            <input type="email" wire:model="email"
                   class="w-full rounded-xl bg-black/20 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
            @error('email') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-xs opacity-60 block mb-1.5">Telefone</label>
            <input type="text" wire:model="phone"
                   class="w-full rounded-xl bg-black/20 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
            @error('phone') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-xs opacity-60 block mb-1.5">Endereço</label>
            <input type="text" wire:model="addressLine" placeholder="Rua, número"
                   class="w-full rounded-xl bg-black/20 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
        </div>

        <div class="grid grid-cols-3 gap-2">
            <input type="text" wire:model="addressCity" placeholder="Cidade"
                   class="col-span-2 rounded-xl bg-black/20 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
            <input type="text" wire:model="addressState" placeholder="UF" maxlength="2"
                   class="rounded-xl bg-black/20 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
        </div>

        <input type="text" wire:model="addressZip" placeholder="CEP"
               class="w-full rounded-xl bg-black/20 focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
               style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">

        <div class="flex items-center gap-3 pt-2">
            <button type="submit"
                    style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                    class="ardesk-shine rounded-xl px-5 py-2.5 text-sm font-semibold transition hover:brightness-110 active:scale-[0.98]">
                Salvar
            </button>
            <button type="button" wire:click="cancel" @click="editing = false"
                    class="rounded-xl px-5 py-2.5 text-sm transition hover:brightness-125"
                    style="box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 15%, transparent);">
                Cancelar
            </button>
        </div>
    </form>

    <form method="POST" action="{{ route('portal.logout') }}" class="ardesk-fade-up mt-6" style="animation-delay: 180ms;">
        @csrf
        <button type="submit" class="ardesk-card w-full flex items-center justify-between rounded-2xl px-4 py-3.5 text-sm text-red-400 transition active:scale-[0.97]"
                style="--ardesk-glow: rgba(248, 113, 113, 0.15); --ardesk-hover-bg: rgba(248, 113, 113, 0.08); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
            <span>Sair da conta</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l3 3m0 0-3 3m3-3H3" />
            </svg>
        </button>
    </form>
</div>
