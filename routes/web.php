<?php

use App\Http\Controllers\PlatformAsaasWebhookController;
use App\Livewire\Public\Signup;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Route;

// Marketing/landing page for the bare base domain only (e.g. "ardesk.test"
// / "lshubs.com" with no subdomain). Constrained by host so it never
// shadows the tenant white-label root registered in routes/portal.php.
Route::domain(config('ardesk.base_domain'))->group(function () {
    Route::get('/', function () {
        // Schappo is a real, paying tenant -- not a fixture -- shown on the
        // landing page as proof this isn't just a mockup.
        $realCustomer = TenantContext::runWithoutTenant(
            fn () => Tenant::query()->where('subdomain', 'schappo')->first()
        );

        return view('marketing.landing', [
            'realCustomer' => $realCustomer,
        ]);
    });

    Route::get('/criar-conta', Signup::class)->name('signup');

    // Léo do portfólio pessoal (leodevss.github.io, site estático): a conversa
    // passa por aqui. CSRF liberado em bootstrap/app.php; CORS em config/cors.php.
    Route::post('/api/portfolio-chat', [\App\Http\Controllers\PortfolioChatController::class, 'reply'])
        ->name('portfolio.chat');

    // LewSoft's own Asaas account posts here (the LSHubs subscription
    // itself, not any one tenant's billing) -- excluded from CSRF in
    // bootstrap/app.php, same reasoning as webhooks/asaas.
    Route::post('/webhooks/platform-asaas', [PlatformAsaasWebhookController::class, 'handle'])->name('webhooks.platform-asaas');

    // Vanity short link for bios (Instagram/LinkedIn etc.), e.g.
    // "lshubs.com/schappo" -- easier to say/type than the full subdomain.
    // Registered last so it never shadows the static routes above; sends
    // the visitor on to the tenant's real Hub Digital, which is what
    // actually resolves the tenant (host-based, via ResolveTenant) and
    // handles the 404/suspended cases -- this route only needs to know
    // the subdomain exists to redirect.
    Route::get('/{subdomain}', function (string $subdomain) {
        $exists = TenantContext::runWithoutTenant(
            fn () => Tenant::query()->where('subdomain', $subdomain)->exists()
        );

        abort_unless($exists, 404);

        return redirect()->away('https://'.$subdomain.'.'.config('ardesk.base_domain').'/');
    })->where('subdomain', '[a-z0-9-]+');
});
