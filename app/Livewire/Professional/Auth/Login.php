<?php

namespace App\Livewire\Professional\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.professional')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public function login(): void
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'professional-login:'.$this->email.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->addError('email', 'Muitas tentativas. Tente novamente em alguns minutos.');

            return;
        }

        // ScopedEloquentUserProvider (config/auth.php -> professional_users)
        // already constrains this lookup to type=professional AND the tenant
        // resolved by ResolveTenant middleware for the current host.
        if (! Auth::guard('professional')->attempt(['email' => $this->email, 'password' => $this->password])) {
            RateLimiter::hit($throttleKey, 60);
            $this->addError('email', 'Credenciais inválidas.');

            return;
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        $this->redirectRoute('professional.schedule', navigate: true);
    }

    public function render()
    {
        return view('livewire.professional.auth.login');
    }
}
