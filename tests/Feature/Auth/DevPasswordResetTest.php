<?php

namespace Tests\Feature\Auth;

use App\Livewire\Dev\Auth\ForgotPassword;
use App\Livewire\Dev\Auth\ResetPassword;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Tests\TestCase;

class DevPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_requesting_a_reset_link_notifies_the_dev_user(): void
    {
        Notification::fake();

        $dev = User::factory()->dev()->create(['email' => 'dev@lewsoft.test']);

        Livewire::test(ForgotPassword::class)
            ->set('email', 'dev@lewsoft.test')
            ->call('send')
            ->assertSet('sent', true);

        Notification::assertSentTo($dev, ResetPasswordLink::class);
    }

    public function test_dev_can_reset_password_with_a_valid_token_and_gets_logged_in(): void
    {
        $dev = User::factory()->dev()->create([
            'email' => 'dev@lewsoft.test',
            'password' => bcrypt('old-password'),
        ]);

        $token = Password::broker('dev_users')->createToken($dev);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'dev@lewsoft.test')
            ->set('password', 'new-password-123')
            ->set('password_confirmation', 'new-password-123')
            ->call('resetPassword')
            ->assertRedirect(route('dev.dashboard'));

        $this->assertTrue(Auth::guard('dev')->check());
        $this->assertTrue(Hash::check('new-password-123', $dev->fresh()->password));
    }

    public function test_invalid_token_is_rejected(): void
    {
        $dev = User::factory()->dev()->create(['email' => 'dev@lewsoft.test']);

        Livewire::test(ResetPassword::class, ['token' => 'token-invalido'])
            ->set('email', 'dev@lewsoft.test')
            ->set('password', 'new-password-123')
            ->set('password_confirmation', 'new-password-123')
            ->call('resetPassword')
            ->assertHasErrors('email');

        $this->assertFalse(Auth::guard('dev')->check());
    }
}
