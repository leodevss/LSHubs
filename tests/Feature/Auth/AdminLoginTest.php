<?php

namespace Tests\Feature\Auth;

use App\Livewire\Admin\Auth\Login;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_log_in_on_their_own_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        User::factory()->admin($tenant)->create([
            'email' => 'admin@schappo.test',
            'password' => bcrypt('secret123'),
        ]);

        TenantContext::set($tenant);

        Livewire::test(Login::class)
            ->set('email', 'admin@schappo.test')
            ->set('password', 'secret123')
            ->call('login')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertTrue(Auth::guard('admin')->check());
    }
}
