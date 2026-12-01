<?php

namespace Tests\Feature\Auth;

use App\Livewire\Admin\Auth\ForgotPassword;
use App\Livewire\Admin\Auth\ResetPassword;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_requesting_a_reset_link_notifies_the_admin_of_that_tenant(): void
    {
        Notification::fake();

        $tenant = Tenant::factory()->create();
        $admin = User::factory()->admin($tenant)->create(['email' => 'admin@schappo.test']);

        TenantContext::set($tenant);

        Livewire::test(ForgotPassword::class)
            ->set('email', 'admin@schappo.test')
            ->call('send')
            ->assertSet('sent', true);

        Notification::assertSentTo($admin, ResetPasswordLink::class);
    }

    public function test_reset_link_does_not_match_an_admin_of_a_different_tenant(): void
    {
        Notification::fake();

        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $adminOfB = User::factory()->admin($tenantB)->create(['email' => 'admin@outratenant.test']);

        TenantContext::set($tenantA);

        Livewire::test(ForgotPassword::class)
            ->set('email', 'admin@outratenant.test')
            ->call('send')
            ->assertSet('sent', true);

        Notification::assertNotSentTo($adminOfB, ResetPasswordLink::class);
    }

    public function test_admin_can_reset_password_with_a_valid_token_and_gets_logged_in(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->admin($tenant)->create([
            'email' => 'admin@schappo.test',
            'password' => bcrypt('old-password'),
        ]);

        TenantContext::set($tenant);

        $token = Password::broker('admin_users')->createToken($admin);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'admin@schappo.test')
            ->set('password', 'new-password-123')
            ->set('password_confirmation', 'new-password-123')
            ->call('resetPassword')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertTrue(Auth::guard('admin')->check());
        $this->assertTrue(Hash::check('new-password-123', $admin->fresh()->password));
    }

    public function test_invalid_token_is_rejected(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->admin($tenant)->create(['email' => 'admin@schappo.test']);

        TenantContext::set($tenant);

        Livewire::test(ResetPassword::class, ['token' => 'token-invalido'])
            ->set('email', 'admin@schappo.test')
            ->set('password', 'new-password-123')
            ->set('password_confirmation', 'new-password-123')
            ->call('resetPassword')
            ->assertHasErrors('email');

        $this->assertFalse(Auth::guard('admin')->check());
    }
}
