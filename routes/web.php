<?php

use App\Http\Controllers\PlatformAsaasWebhookController;
use App\Livewire\Public\Signup;
use Illuminate\Support\Facades\Route;

// Marketing/landing page for the bare base domain only (e.g. "ardesk.test"
// / "lshubs.com" with no subdomain). Constrained by host so it never
// shadows the tenant white-label root registered in routes/portal.php.
Route::domain(config('ardesk.base_domain'))->group(function () {
    Route::get('/', function () {
        return view('marketing.landing');
    });

    Route::get('/criar-conta', Signup::class)->name('signup');

    // LewSoft's own Asaas account posts here (the LSHubs subscription
    // itself, not any one tenant's billing) -- excluded from CSRF in
    // bootstrap/app.php, same reasoning as webhooks/asaas.
    Route::post('/webhooks/platform-asaas', [PlatformAsaasWebhookController::class, 'handle'])->name('webhooks.platform-asaas');
});
