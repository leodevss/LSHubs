@php $tenant = \App\Support\TenantContext::current(); @endphp
<div class="min-h-[65vh] flex flex-col justify-center">
    <div class="text-center mb-7 ardesk-fade-up">
        <div class="relative inline-block">
            <span class="ardesk-ring pointer-events-none absolute inset-0 rounded-full" style="box-shadow: 0 0 0 2px {{ $theme['button'] }};"></span>
            @if ($tenant->logoUrl())
                <img src="{{ $tenant->logoUrl() }}" alt="{{ $tenant->name }}"
                     class="relative mx-auto h-16 w-16 rounded-full object-cover ring-1 ring-white/10 shadow-lg shadow-black/40">
            @else
                <div class="relative mx-auto h-16 w-16 rounded-full bg-gradient-to-br from-neutral-700 to-neutral-900 ring-1 ring-white/10 shadow-lg shadow-black/40 flex items-center justify-center text-lg font-semibold text-neutral-200">
                    {{ mb_substr($tenant->name, 0, 1) }}
                </div>
            @endif
        </div>
        <h1 class="text-xl font-semibold mt-4 tracking-tight">Área do Cliente</h1>
        <p class="text-sm opacity-60 mt-1.5">
            {{ $showCreateForm ? 'Leva menos de um minuto' : 'Entre com seu CPF pra continuar' }}
        </p>
    </div>

    @if ($justCreatedName)
        <div class="ardesk-fade-up rounded-2xl p-4 mb-4 flex items-center gap-3"
             style="background-color: color-mix(in srgb, #34d399 12%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, #34d399 28%, transparent);">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-400/15 text-emerald-300">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4.5 w-4.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            </span>
            <p class="text-sm text-emerald-300 leading-snug">
                <strong>Conta criada, {{ $justCreatedName }}!</strong><br>
                <span class="opacity-90">Digite seu CPF abaixo pra entrar.</span>
            </p>
        </div>
    @endif

    {{-- Segmented tabs: two visually distinct actions (entrar / cadastrar) --}}
    <div class="ardesk-fade-up flex gap-1 rounded-2xl p-1 mb-4"
         style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 8%, transparent);">
        <button type="button" wire:click="openLoginForm"
                class="flex-1 rounded-xl py-2.5 text-sm font-medium transition-all duration-200"
                style="{{ ! $showCreateForm ? 'background-color: '.$theme['button'].'; color: '.$theme['text'].';' : 'opacity: 0.55;' }}">
            Entrar
        </button>
        <button type="button" wire:click="openCreateForm"
                class="flex-1 rounded-xl py-2.5 text-sm font-medium transition-all duration-200"
                style="{{ $showCreateForm ? 'background-color: '.$theme['button'].'; color: '.$theme['text'].';' : 'opacity: 0.55;' }}">
            Criar conta
        </button>
    </div>

    <div class="ardesk-fade-up rounded-3xl p-6"
         style="background-color: color-mix(in srgb, {{ $theme['foreground'] }} 4%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $theme['foreground'] }} 9%, transparent), 0 20px 50px -25px rgba(0,0,0,0.45);">
        @if (! $showCreateForm)
            <form wire:submit="login" wire:key="login-form" class="space-y-4">
                <div>
                    <input
                        type="text"
                        inputmode="numeric"
                        autocomplete="off"
                        wire:key="cpf-login-input"
                        x-mask="999.999.999-99"
                        placeholder="000.000.000-00"
                        wire:model="cpf"
                        class="w-full rounded-xl bg-black/20 px-4 py-4 text-xl text-center tracking-wider font-medium placeholder:opacity-30 focus:outline-none focus:ring-2 transition"
                        style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};"
                    >
                    @error('cpf') <p class="text-sm text-red-400 mt-2 text-center">{{ $message }}</p> @enderror
                </div>
                <button type="submit"
                        style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                        class="ardesk-shine w-full rounded-xl font-semibold py-4 text-base transition hover:brightness-110 active:scale-[0.98]">
                    Entrar
                </button>
            </form>
        @else
            <form wire:submit="createAccount" wire:key="create-form" class="space-y-3.5">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <span class="text-xs opacity-50 block mb-1.5 ml-0.5">Nome</span>
                        <input type="text" wire:model="createFirstName" wire:key="create-first-name" placeholder="Ana"
                               class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-30 focus:outline-none focus:ring-2 transition"
                               style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                        @error('createFirstName') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <span class="text-xs opacity-50 block mb-1.5 ml-0.5">Sobrenome</span>
                        <input type="text" wire:model="createLastName" wire:key="create-last-name" placeholder="Souza"
                               class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-30 focus:outline-none focus:ring-2 transition"
                               style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                        @error('createLastName') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <span class="text-xs opacity-50 block mb-1.5 ml-0.5">Telefone</span>
                    <input type="text" inputmode="numeric" x-mask="(99) 99999-9999" wire:model="createPhone" wire:key="create-phone" placeholder="(00) 00000-0000"
                           class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-30 focus:outline-none focus:ring-2 transition"
                           style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                    @error('createPhone') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <span class="text-xs opacity-50 block mb-1.5 ml-0.5">CPF</span>
                    <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="createCpf" wire:key="create-cpf-input" placeholder="000.000.000-00"
                           class="w-full rounded-xl bg-black/20 px-3.5 py-3 text-sm placeholder:opacity-30 focus:outline-none focus:ring-2 transition"
                           style="box-shadow: inset 0 0 0 1.5px color-mix(in srgb, {{ $theme['foreground'] }} 20%, transparent); --tw-ring-color: {{ $theme['button'] }};">
                    @error('createCpf') <p class="text-xs text-red-400 mt-1.5">{{ $message }}</p> @enderror
                </div>
                <button type="submit"
                        style="background-color: {{ $theme['button'] }}; color: {{ $theme['text'] }};"
                        class="ardesk-shine w-full rounded-xl font-semibold py-3.5 text-sm transition hover:brightness-110 active:scale-[0.98] mt-1">
                    Criar minha conta
                </button>
            </form>
        @endif
    </div>

    <a href="{{ route('portal.hub') }}" class="block text-center text-sm opacity-60 hover:opacity-100 transition mt-6">
        &larr; Voltar
    </a>
</div>
