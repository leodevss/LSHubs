<?php

namespace Tests\Feature\Auth;

use App\Livewire\Dev\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class DevLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_dev_can_log_in_with_valid_credentials(): void
    {
        User::factory()->dev()->create([
            'email' => 'dev@lewsoft.test',
            'password' => bcrypt('secret123'),
        ]);

        Livewire::test(Login::class)
            ->set('email', 'dev@lewsoft.test')
            ->set('password', 'secret123')
            ->call('login')
            ->assertRedirect(route('dev.dashboard'));

        $this->assertTrue(Auth::guard('dev')->check());
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->dev()->create([
            'email' => 'dev@lewsoft.test',
            'password' => bcrypt('secret123'),
        ]);

        Livewire::test(Login::class)
            ->set('email', 'dev@lewsoft.test')
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertFalse(Auth::guard('dev')->check());
    }
}
