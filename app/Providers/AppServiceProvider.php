<?php

namespace App\Providers;

use App\Auth\ScopedEloquentUserProvider;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Must run in register(), not boot(): Livewire registers its default
        // /livewire/update route during its own service provider's boot(),
        // which (via package auto-discovery) runs before this provider's
        // boot(). register() runs before ANY provider boots, so this wins
        // the race and Livewire's default-route guard (`! $this->updateRoute`)
        // correctly skips registering its own.
        //
        // Why this route needs resolve.tenant at all: every wire:click /
        // wire:submit interaction fires a SEPARATE HTTP request to this one
        // shared endpoint, not to the page's original URL. Without this, that
        // request carries no tenant context, so any component action that
        // reads TenantContext::current() (login, hub settings, the quick-quote
        // form, ...) breaks with a null-tenant error the moment a visitor
        // clicks anything -- even though the initial page load looks fine.
        Livewire::setUpdateRoute(function ($handle) {
            return Route::post('/livewire/update', $handle)->middleware(['web', ResolveTenant::class]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('dev-scoped', function ($app, array $config) {
            return new ScopedEloquentUserProvider($app['hash'], $config['model'], 'dev');
        });

        Auth::provider('admin-scoped', function ($app, array $config) {
            return new ScopedEloquentUserProvider($app['hash'], $config['model'], 'admin');
        });

        Auth::provider('professional-scoped', function ($app, array $config) {
            return new ScopedEloquentUserProvider($app['hash'], $config['model'], 'professional');
        });
    }
}
