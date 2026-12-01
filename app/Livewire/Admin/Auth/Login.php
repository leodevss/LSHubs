<?php

namespace App\Livewire\Admin\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.auth', ['variant' => 'admin', 'title' => 'Entrar'])]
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

        $throttleKey = 'admin-login:'.$this->email.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->addError('email', 'Muitas tentativas. Tente novamente em alguns minutos.');

            return;
        }

        // ScopedEloquentUserProvider (config/auth.php -> admin_users) already
        // constrains this lookup to type=admin AND the tenant resolved by
        // ResolveTenant middleware for the current host.
        if (! Auth::guard('admin')->attempt(['email' => $this->email, 'password' => $this->password])) {
            RateLimiter::hit($throttleKey, 60);
            $this->addError('email', 'Credenciais inválidas.');

            return;
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        $this->redirectRoute('admin.dashboard', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.auth.login');
    }
}
