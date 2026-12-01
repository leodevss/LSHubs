<?php

namespace App\Livewire\Admin\Auth;

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.auth', ['variant' => 'admin', 'title' => 'Entrar'])]
class ForgotPassword extends Component
{
    public string $email = '';

    public bool $sent = false;

    public function send(): void
    {
        $this->validate(['email' => ['required', 'email']]);

        $throttleKey = 'admin-forgot-password:'.$this->email.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->addError('email', 'Muitas tentativas. Tente novamente em alguns minutos.');

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        Password::broker('admin_users')->sendResetLink(['email' => $this->email]);

        // Same message whether the e-mail exists or not -- doesn't reveal
        // which admin accounts exist on this tenant.
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.admin.auth.forgot-password');
    }
}
