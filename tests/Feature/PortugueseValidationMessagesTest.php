<?php

namespace Tests\Feature;

use App\Livewire\Dev\Auth\Login as DevLogin;
use App\Livewire\Dev\Auth\ResetPassword as DevResetPassword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PortugueseValidationMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_shows_validation_errors_in_portuguese(): void
    {
        $dev = User::factory()->dev()->create();

        Livewire::test(DevResetPassword::class, ['token' => 'fake-token'])
            ->set('email', $dev->email)
            ->set('password', '123')
            ->set('password_confirmation', '456')
            ->call('resetPassword')
            ->assertHasErrors(['password'])
            ->assertSee('deve ter pelo menos 8 caracteres')
            ->assertDontSee('must be at least');
    }

    public function test_login_shows_required_field_errors_in_portuguese(): void
    {
        Livewire::test(DevLogin::class)
            ->set('email', '')
            ->set('password', '')
            ->call('login')
            ->assertHasErrors(['email', 'password'])
            ->assertSee('é obrigatório')
            ->assertDontSee('field is required');
    }
}
