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
                    {{ $customer->address_line }}@if($customer->complemento), {{ $customer->complemento }}@endif@if($customer->address_city), {{ $customer->address_city }}@endif@if($customer->address_state)/{{ $customer->address_state }}@endif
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
                   class="w-full rounded-xl focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
            @error('name') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-xs opacity-60 block mb-1.5">E-mail</label>
            <input type="email" wire:model="email"
                   class="w-full rounded-xl focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
            @error('email') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-xs opacity-60 block mb-1.5">Telefone</label>
            <input type="text" wire:model="phone"
                   class="w-full rounded-xl focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
            @error('phone') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="text-xs opacity-60 block mb-1.5">Endereço</label>
            <input type="text" wire:model="addressLine" placeholder="Rua, número"
                   class="w-full rounded-xl focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
        </div>

        <div>
            <label class="text-xs opacity-60 block mb-1.5">Complemento</label>
            <input type="text" wire:model="complemento" placeholder="Apto, bloco, sala... (opcional)"
                   class="w-full rounded-xl focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
        </div>

        <div class="grid grid-cols-3 gap-2">
            <input type="text" wire:model="addressCity" placeholder="Cidade"
                   class="col-span-2 rounded-xl focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
            <input type="text" wire:model="addressState" placeholder="UF" maxlength="2"
                   class="rounded-xl focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
                   style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">
        </div>

        <input type="text" wire:model="addressZip" placeholder="CEP"
               class="w-full rounded-xl focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition"
               style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 12%, transparent);">

        <div class="flex items-center gap-3 pt-2">
            <button type="submit"
                    style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                    class="ardesk-shine rounded-xl px-5 py-2.5 text-sm font-semibold transition hover:brightness-110 active:scale-[0.98]">
                Salvar
            </button>
            <button type="button" wire:click="cancel" @click="editing = false"
                    class="rounded-xl px-5 py-2.5 text-sm transition hover:brightness-125"
                    style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 15%, transparent);">
                Cancelar
            </button>
        </div>
    </form>

    @if ($hasServiceOrders || $hasContract)
        <div class="ardesk-fade-up rounded-2xl overflow-hidden backdrop-blur mt-6" style="animation-delay: 150ms; box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 10%, transparent);">
            @if ($hasServiceOrders)
                <a href="{{ route('portal.service-orders.index') }}" class="flex items-center gap-3 px-4 py-3.5 border-b transition hover:brightness-125" style="border-color: color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent);">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full" style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75a4.5 4.5 0 0 1-4.884 4.484c-1.076-.091-2.264.071-2.95.904l-7.152 8.684a2.548 2.548 0 1 1-3.586-3.586l8.684-7.152c.833-.686.995-1.874.904-2.95a4.5 4.5 0 0 1 6.336-4.486l-3.276 3.276a3.004 3.004 0 0 0 2.25 2.25l3.276-3.276c.256.565.398 1.192.398 1.852Z" />
                        </svg>
                    </span>
                    <span class="flex-1 text-sm font-medium">Meus serviços</span>
                    @if ($openServiceOrderCount > 0)
                        <span class="text-xs font-medium px-2 py-0.5 rounded-full" style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">{{ $openServiceOrderCount }}</span>
                    @endif
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 opacity-40 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            @endif
            @if ($hasContract)
                <a href="{{ route('portal.contract') }}" class="flex items-center gap-3 px-4 py-3.5 transition hover:brightness-125">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full" style="background-color: color-mix(in srgb, {{ $theme['button'] }} 15%, transparent); color: {{ $theme['button'] }};">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                    </span>
                    <span class="flex-1 text-sm font-medium">Meu contrato</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 opacity-40 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            @endif
        </div>
    @endif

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
