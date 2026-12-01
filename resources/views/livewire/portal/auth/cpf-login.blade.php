{{--
    Área do cliente -- entrar com CPF + código no WhatsApp, ou criar conta.
    O formulário fica no topo: tudo que importa aparece sem precisar rolar,
    mesmo em celular pequeno ou com a fonte aumentada.
--}}
@php
    $tenant = \App\Support\TenantContext::current();
    $fg = $theme['foreground'];
    $btn = $theme['button'];
    $display = "font-family: 'Nunito', ui-rounded, system-ui, sans-serif;";
    $soft = "color: color-mix(in srgb, {$fg} 62%, transparent);";
    $card = "background-color: color-mix(in srgb, {$fg} 4%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 10%, transparent), 0 24px 60px -30px rgba(0,0,0,0.35);";
    $field = "background-color: color-mix(in srgb, {$fg} 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 16%, transparent); color: {$fg}; --tw-ring-color: {$btn};";
    $fieldClass = 'w-full h-[3.25rem] rounded-2xl px-4 text-[17px] font-semibold placeholder:font-medium placeholder:opacity-35 focus:outline-none focus:ring-2 transition';
    $primary = "background-color: {$btn}; color: {$theme['text']};";
    $primaryClass = 'ardesk-shine flex h-[3.25rem] w-full items-center justify-center gap-2 rounded-2xl text-[16px] font-extrabold transition hover:brightness-110 active:scale-[0.985] disabled:opacity-60';
    $label = 'mb-1.5 block text-[13px] font-bold';
@endphp
<div class="mx-auto flex min-h-[100dvh] w-full max-w-md flex-col px-5 pb-6" style="padding-top: max(1rem, env(safe-area-inset-top));">

    {{-- Topo compacto: voltar + loja --}}
    <div class="flex items-center gap-3">
        <a href="{{ route('portal.hub') }}" aria-label="Voltar" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full transition hover:scale-105"
           style="background-color: color-mix(in srgb, {{ $fg }} 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $fg }} 12%, transparent);">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
        </a>
        <div class="flex min-w-0 flex-1 items-center gap-2.5">
            @if ($tenant->logoUrl())
                <img src="{{ $tenant->logoUrl() }}" alt="" class="h-9 w-9 shrink-0 rounded-xl object-cover">
            @else
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[15px] font-extrabold" style="{{ $primary }}">{{ mb_strtoupper(mb_substr($tenant->name, 0, 1)) }}</span>
            @endif
            <span class="truncate text-[14px] font-bold">{{ $tenant->name }}</span>
        </div>
    </div>

    {{-- Título --}}
    <div class="mt-6">
        <h1 class="text-[28px] font-extrabold leading-[1.1] tracking-tight" style="{{ $display }}">
            @if ($step === 'codigo')
                Confirme que é você
            @elseif ($showCreateForm)
                Crie sua conta
            @else
                Área do cliente
            @endif
        </h1>
        <p class="mt-1.5 text-[15px] font-medium leading-snug" style="{{ $soft }}">
            @if ($step === 'codigo')
                Mandamos um código de 6 números no seu WhatsApp.
            @elseif ($showCreateForm)
                Leva menos de um minuto.
            @else
                Suas cobranças, contrato, pedidos e horários.
            @endif
        </p>
    </div>

    @if ($justCreatedName)
        <div class="mt-4 flex items-center gap-3 rounded-2xl p-3.5" style="background-color: color-mix(in srgb, #34d399 12%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, #34d399 28%, transparent);">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-400/20 text-emerald-500">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
            </span>
            <p class="text-[14px] leading-snug"><strong>Conta criada, {{ $justCreatedName }}!</strong> Agora é só digitar seu CPF.</p>
        </div>
    @endif

    {{-- Formulário --}}
    <div class="mt-5 rounded-[28px] p-4 sm:p-5" style="{{ $card }}">
        @if ($step !== 'codigo')
            <div class="mb-4 flex rounded-2xl p-1" style="background-color: color-mix(in srgb, {{ $fg }} 6%, transparent);">
                <button type="button" wire:click="openLoginForm" class="flex-1 rounded-xl py-2.5 text-[14px] font-bold transition"
                        style="{{ ! $showCreateForm ? $primary : 'opacity: 0.6;' }}">Entrar</button>
                <button type="button" wire:click="openCreateForm" class="flex-1 rounded-xl py-2.5 text-[14px] font-bold transition"
                        style="{{ $showCreateForm ? $primary : 'opacity: 0.6;' }}">Criar conta</button>
            </div>
        @endif

        @if ($step === 'codigo')
            {{-- 6 casinhas: um campo de verdade por cima, invisível; confirma sozinho no 6º número --}}
            <form wire:key="codigo-form" class="space-y-4"
                  x-data="{ v: '' }" x-init="$nextTick(() => $refs.code.focus())"
                  @submit.prevent="$wire.set('codigo', v, false); $wire.verificarCodigo()">
                <label class="relative block cursor-text" @click="$refs.code.focus()">
                    <span class="sr-only">Código de 6 números</span>
                    <input x-ref="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" wire:key="codigo-input"
                           x-model="v"
                           @input="v = v.replace(/\D/g, '').slice(0, 6); $el.value = v; if (v.length === 6) $nextTick(() => $el.form.requestSubmit())"
                           class="absolute inset-0 z-10 h-full w-full opacity-0" style="caret-color: transparent;">
                    <span class="grid grid-cols-6 gap-2">
                        @for ($d = 0; $d < 6; $d++)
                            <span class="flex h-14 items-center justify-center rounded-2xl text-[24px] font-extrabold tabular-nums transition"
                                  style="{{ $field }}"
                                  :style="v.length === {{ $d }} ? 'box-shadow: inset 0 0 0 2px {{ $btn }}' : ''"
                                  x-text="v[{{ $d }}] || ''"></span>
                        @endfor
                    </span>
                </label>
                @error('codigo') <p class="text-center text-[13px] font-semibold text-red-500">{{ $message }}</p> @enderror
                <button type="submit" wire:loading.attr="disabled" wire:target="verificarCodigo" class="{{ $primaryClass }}" style="{{ $primary }}">
                    <span wire:loading.remove wire:target="verificarCodigo">Entrar</span>
                    <span wire:loading wire:target="verificarCodigo">Conferindo...</span>
                </button>
                <div class="flex items-center justify-between text-[13.5px] font-bold">
                    <button type="button" wire:click="voltar" class="py-1 opacity-60 transition hover:opacity-100">Trocar CPF</button>
                    <button type="button" wire:click="reenviarCodigo" wire:loading.attr="disabled" wire:target="reenviarCodigo" class="py-1 transition hover:opacity-80" style="color: {{ $btn }};">
                        <span wire:loading.remove wire:target="reenviarCodigo">Reenviar código</span>
                        <span wire:loading wire:target="reenviarCodigo">Enviando...</span>
                    </button>
                </div>
            </form>
        @elseif (! $showCreateForm)
            <form wire:submit="solicitarCodigo" wire:key="login-form" class="space-y-3">
                <div>
                    <label for="cpf-login" class="{{ $label }}" style="{{ $soft }}">Seu CPF</label>
                    <input id="cpf-login" type="text" inputmode="numeric" autocomplete="off" wire:key="cpf-login-input" x-mask="999.999.999-99"
                           placeholder="000.000.000-00" wire:model="cpf" class="{{ $fieldClass }} tracking-wide" style="{{ $field }}">
                    @error('cpf') <p class="mt-2 text-[13px] font-semibold text-red-500">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="solicitarCodigo" class="{{ $primaryClass }}" style="{{ $primary }}">
                    <span wire:loading.remove wire:target="solicitarCodigo">Continuar</span>
                    <span wire:loading wire:target="solicitarCodigo">Um instante...</span>
                </button>
                <p class="flex items-center justify-center gap-1.5 pt-1 text-[12.5px] font-medium" style="{{ $soft }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5 shrink-0" style="color: #25D366;"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.9 9.9 0 0 0 4.75 1.21h.01c5.46 0 9.9-4.45 9.9-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Z" /></svg>
                    Você recebe um código no WhatsApp pra entrar
                </p>
            </form>
        @else
            <form wire:submit="createAccount" wire:key="create-form" class="space-y-3">
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="{{ $label }}" style="{{ $soft }}">Nome</label>
                        <input type="text" wire:model="createFirstName" wire:key="create-first-name" placeholder="Ana" autocomplete="given-name" class="{{ $fieldClass }}" style="{{ $field }}">
                        @error('createFirstName') <p class="mt-1 text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" style="{{ $soft }}">Sobrenome</label>
                        <input type="text" wire:model="createLastName" wire:key="create-last-name" placeholder="Souza" autocomplete="family-name" class="{{ $fieldClass }}" style="{{ $field }}">
                        @error('createLastName') <p class="mt-1 text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="{{ $label }}" style="{{ $soft }}">WhatsApp</label>
                    <input type="text" inputmode="numeric" x-mask="(99) 99999-9999" wire:model="createPhone" wire:key="create-phone" placeholder="(00) 00000-0000" autocomplete="tel" class="{{ $fieldClass }}" style="{{ $field }}">
                    @error('createPhone') <p class="mt-1 text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $label }}" style="{{ $soft }}">CPF</label>
                    <input type="text" inputmode="numeric" x-mask="999.999.999-99" wire:model="createCpf" wire:key="create-cpf-input" placeholder="000.000.000-00" class="{{ $fieldClass }}" style="{{ $field }}">
                    @error('createCpf') <p class="mt-1 text-[12px] font-semibold text-red-500">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="createAccount" class="{{ $primaryClass }} !mt-4" style="{{ $primary }}">
                    <span wire:loading.remove wire:target="createAccount">Criar minha conta</span>
                    <span wire:loading wire:target="createAccount">Criando...</span>
                </button>
            </form>
        @endif
    </div>

    {{-- O que tem aqui (fica abaixo do formulário) --}}
    @if ($step !== 'codigo' && ! $showCreateForm)
        <div class="mt-6 grid grid-cols-2 gap-2.5">
            @foreach ([
                ['M3 7.5 5.25 6l2.25 1.5L9.75 6 12 7.5 14.25 6l2.25 1.5L18.75 6 21 7.5v11.25L18.75 18l-2.25 1.5-2.25-1.5-2.25 1.5-2.25-1.5-2.25 1.5L5.25 18 3 18.75V7.5Z', 'Boletos e PIX', '2ª via na hora'],
                ['M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z', 'Contrato', 'sempre à mão'],
                ['M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5', 'Horários', 'marcados com a loja'],
                ['M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z', 'Pedidos', 'acompanhe a entrega'],
            ] as [$icon, $title, $sub])
                <div class="flex items-center gap-2.5 rounded-2xl p-3" style="background-color: color-mix(in srgb, {{ $fg }} 4%, transparent);">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl" style="background-color: color-mix(in srgb, {{ $btn }} 14%, transparent); color: {{ $btn }};">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-[18px] w-[18px]"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" /></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[13px] font-extrabold leading-tight">{{ $title }}</span>
                        <span class="block truncate text-[11.5px] font-medium" style="{{ $soft }}">{{ $sub }}</span>
                    </span>
                </div>
            @endforeach
        </div>
    @endif

    <p class="mt-auto flex items-center justify-center gap-1.5 pt-8 text-[12px] font-medium" style="{{ $soft }}">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
        Seus dados ficam protegidos (LGPD)
    </p>
</div>
