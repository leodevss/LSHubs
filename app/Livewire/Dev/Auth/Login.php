<?php

namespace App\Livewire\Dev\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.auth', ['variant' => 'dev', 'title' => 'Entrar'])]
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

        $throttleKey = 'dev-login:'.$this->email.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->addError('email', 'Muitas tentativas. Tente novamente em alguns minutos.');

            return;
        }

        if (! Auth::guard('dev')->attempt(['email' => $this->email, 'password' => $this->password])) {
            RateLimiter::hit($throttleKey, 60);
            $this->addError('email', 'Credenciais inválidas.');

            return;
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        $this->redirectRoute('dev.dashboard', navigate: true);
    }

    public function render()
    {
        return view('livewire.dev.auth.login');
    }
}
