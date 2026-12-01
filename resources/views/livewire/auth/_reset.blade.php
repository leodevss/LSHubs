{{-- Nova senha (link do e-mail). --}}
<div>
    <h2 class="auth-display text-[30px] leading-tight text-slate-900">Crie uma senha nova</h2>
    <p class="mt-1.5 text-[15px] text-slate-500">Use pelo menos 8 caracteres.</p>
    <form wire:submit="resetPassword" class="mt-8 space-y-5">
        <div>
            <label for="reset-email" class="auth-label">E-mail</label>
            <input id="reset-email" type="email" wire:model="email" autocomplete="email" class="auth-input">
            @error('email') <p class="mt-1.5 text-[13px] font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="reset-password" class="auth-label">Nova senha</label>
            <input id="reset-password" type="password" wire:model="password" autocomplete="new-password" autofocus class="auth-input">
            @error('password') <p class="mt-1.5 text-[13px] font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="reset-password2" class="auth-label">Repita a nova senha</label>
            <input id="reset-password2" type="password" wire:model="password_confirmation" autocomplete="new-password" class="auth-input">
        </div>
        <button type="submit" wire:loading.attr="disabled" wire:target="resetPassword" class="auth-btn">
            <span wire:loading.remove wire:target="resetPassword">Salvar nova senha</span>
            <span wire:loading wire:target="resetPassword">Salvando...</span>
        </button>
    </form>
</div>
