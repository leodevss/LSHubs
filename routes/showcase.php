<?php

use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Route;

// Fixed reserved subdomain ("lshubs.{base_domain}") -- a compact showcase
// page meant for links shared outside the app (Instagram bio etc.), never
// resolved as a tenant. Mirrors the same demo tenants used on the main
// marketing page (routes/web.php).
Route::get('/', function () {
    $demoTenants = TenantContext::runWithoutTenant(
        fn () => Tenant::query()->whereIn('subdomain', ['lew', 'lojademo', 'locafacil'])->get()->keyBy('subdomain')
    );

    return view('marketing.showcase', [
        'demoScheduling' => $demoTenants->get('lew'),
        'demoCatalog' => $demoTenants->get('lojademo'),
        'demoRental' => $demoTenants->get('locafacil'),
    ]);
});
