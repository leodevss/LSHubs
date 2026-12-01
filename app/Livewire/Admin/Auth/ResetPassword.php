<?php

namespace App\Livewire\Admin\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.auth', ['variant' => 'admin', 'title' => 'Entrar'])]
class ResetPassword extends Component
{
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request()->query('email', '');
    }

    public function resetPassword(): void
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::broker('admin_users')->reset(
            ['email' => $this->email, 'password' => $this->password, 'password_confirmation' => $this->password_confirmation, 'token' => $this->token],
            function (CanResetPassword $user) {
                $user->forceFill(['password' => Hash::make($this->password), 'remember_token' => Str::random(60)])->save();

                event(new PasswordReset($user));

                Auth::guard('admin')->login($user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            $this->addError('email', 'Esse link não é mais válido. Peça um novo.');

            return;
        }

        session()->regenerate();

        $this->redirectRoute('admin.dashboard', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.auth.reset-password');
    }
}
