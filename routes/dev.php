<?php

use App\Livewire\Dev\Auth\Login;
use App\Livewire\Dev\Dashboard;
use App\Livewire\Dev\Tenants\Create as TenantsCreate;
use App\Livewire\Dev\Tenants\Edit as TenantsEdit;
use App\Livewire\Dev\Tenants\Index as TenantsIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Nivel 1 -- Area do Dev (LewSoft). Served only on the fixed
// "{dev_subdomain}.{base_domain}" host (see bootstrap/app.php). No tenant
// context exists here.

Route::middleware('guest:dev')->group(function () {
    Route::get('/login', Login::class)->name('dev.login');
});

Route::middleware('auth:dev')->group(function () {
    Route::get('/', Dashboard::class)->name('dev.dashboard');
    Route::get('/tenants', TenantsIndex::class)->name('dev.tenants.index');
    Route::get('/tenants/create', TenantsCreate::class)->name('dev.tenants.create');
    Route::get('/tenants/{tenant}', TenantsEdit::class)->name('dev.tenants.edit');

    Route::post('/logout', function (Request $request) {
        Auth::guard('dev')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('dev.login');
    })->name('dev.logout');
});
