{{-- Formulário de entrar -- igual pro lojista e pra equipe. $forgotRoute = rota do "esqueci a senha". --}}
<div x-data="{ show: false }">
    <h2 class="auth-display text-[30px] leading-tight text-slate-900">Bem-vindo de volta</h2>
    <p class="mt-1.5 text-[15px] text-slate-500">{{ $subtitle }}</p>

    <form wire:submit="login" class="mt-8 space-y-5">
        <div>
            <label for="login-email" class="auth-label">E-mail</label>
            <input id="login-email" type="email" wire:model="email" autocomplete="email" autofocus placeholder="voce@email.com" class="auth-input">
            @error('email') <p class="mt-1.5 text-[13px] font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <div class="mb-2 flex items-center justify-between">
                <label for="login-password" class="auth-label !mb-0">Senha</label>
                <a href="{{ route($forgotRoute) }}" wire:navigate class="text-[13px] font-bold text-[#1f9e6b] hover:text-[#157a53]">Esqueci a senha</a>
            </div>
            <div class="relative">
                <input id="login-password" :type="show ? 'text' : 'password'" type="password" wire:model="password" autocomplete="current-password" placeholder="Sua senha" class="auth-input !pr-12">
                <button type="button" @click="show = ! show" :aria-label="show ? 'Esconder senha' : 'Mostrar senha'"
                        class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-400 hover:text-slate-700">
                    <svg x-show="! show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                    <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" /></svg>
                </button>
            </div>
            @error('password') <p class="mt-1.5 text-[13px] font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>
        <button type="submit" wire:loading.attr="disabled" wire:target="login" class="auth-btn !mt-7">
            <span wire:loading.remove wire:target="login">Entrar</span>
            <span wire:loading wire:target="login">Entrando...</span>
        </button>
    </form>
</div>
