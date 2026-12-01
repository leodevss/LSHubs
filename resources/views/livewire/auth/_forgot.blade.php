{{-- Esqueci a senha -- $loginRoute = volta pro login. --}}
<div>
    <a href="{{ route($loginRoute) }}" wire:navigate class="inline-flex items-center gap-1.5 text-[13px] font-bold text-slate-500 hover:text-slate-900">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
        Voltar pro login
    </a>

    @if ($sent)
        <div class="mt-8">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-[#1f9e6b]">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-7 w-7"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
            </span>
            <h2 class="auth-display mt-5 text-[30px] leading-tight text-slate-900">Confira seu e-mail</h2>
            <p class="mt-2 text-[15px] leading-relaxed text-slate-500">Se esse e-mail tiver uma conta aqui, mandamos um link pra criar uma senha nova. Olhe também a caixa de spam.</p>
        </div>
    @else
        <h2 class="auth-display mt-8 text-[30px] leading-tight text-slate-900">Esqueceu a senha?</h2>
        <p class="mt-1.5 text-[15px] text-slate-500">Sem problema. Mandamos um link pro seu e-mail.</p>
        <form wire:submit="send" class="mt-8 space-y-5">
            <div>
                <label for="forgot-email" class="auth-label">E-mail</label>
                <input id="forgot-email" type="email" wire:model="email" autocomplete="email" autofocus placeholder="voce@email.com" class="auth-input">
                @error('email') <p class="mt-1.5 text-[13px] font-semibold text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" wire:target="send" class="auth-btn">
                <span wire:loading.remove wire:target="send">Enviar link</span>
                <span wire:loading wire:target="send">Enviando...</span>
            </button>
        </form>
    @endif
</div>
