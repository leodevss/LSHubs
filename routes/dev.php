<?php

use App\Livewire\Dev\Auth\ForgotPassword;
use App\Livewire\Dev\Auth\Login;
use App\Livewire\Dev\Auth\ResetPassword;
use App\Livewire\Dev\Dashboard;
use App\Livewire\Dev\Prospeccao\Dashboard as ProspeccaoDashboard;
use App\Livewire\Dev\Prospeccao\Fila as ProspeccaoFila;
use App\Livewire\Dev\Prospeccao\Pipeline as ProspeccaoPipeline;
use App\Livewire\Dev\Prospeccao\Prospects\Buscar as ProspectsBuscar;
use App\Livewire\Dev\Prospeccao\Prospects\Create as ProspectsCreate;
use App\Livewire\Dev\Prospeccao\Prospects\Importar as ProspectsImportar;
use App\Livewire\Dev\Prospeccao\Prospects\Index as ProspectsIndex;
use App\Livewire\Dev\Prospeccao\Prospects\Show as ProspectsShow;
use App\Livewire\Dev\Prospeccao\RoteiroPresencial;
use App\Livewire\Dev\Prospeccao\Templates\Create as TemplatesCreate;
use App\Livewire\Dev\Prospeccao\Templates\Edit as TemplatesEdit;
use App\Livewire\Dev\Prospeccao\Templates\Index as TemplatesIndex;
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
    Route::get('/esqueci-senha', ForgotPassword::class)->name('dev.password.request');
    Route::get('/redefinir-senha/{token}', ResetPassword::class)->name('dev.password.reset');
});

Route::middleware('auth:dev')->group(function () {
    Route::get('/', Dashboard::class)->name('dev.dashboard');
    Route::get('/tenants', TenantsIndex::class)->name('dev.tenants.index');
    Route::get('/tenants/create', TenantsCreate::class)->name('dev.tenants.create');
    Route::get('/tenants/{tenant}', TenantsEdit::class)->name('dev.tenants.edit');
    Route::get('/problemas', \App\Livewire\Dev\Problemas\Index::class)->name('dev.problemas.index');
    Route::get('/problemas/{report}', \App\Livewire\Dev\Problemas\Show::class)->name('dev.problemas.show');

    // Prospecção -- CRM interno da LewSoft pra abordagem comercial do LSHubs.
    // Não é tenant-scoped: é dado do próprio negócio, não de um lojista.
    Route::prefix('prospeccao')->name('dev.prospeccao.')->group(function () {
        Route::get('/', ProspeccaoDashboard::class)->name('dashboard');
        Route::get('/fila', ProspeccaoFila::class)->name('fila');
        Route::get('/funil', ProspeccaoPipeline::class)->name('pipeline');
        Route::get('/roteiro', RoteiroPresencial::class)->name('roteiro');
        Route::get('/prospects', ProspectsIndex::class)->name('prospects.index');
        Route::get('/prospects/importar', ProspectsImportar::class)->name('prospects.importar');
        Route::get('/prospects/buscar', ProspectsBuscar::class)->name('prospects.buscar');
        Route::get('/prospects/novo', ProspectsCreate::class)->name('prospects.create');
        Route::get('/prospects/{prospect}', ProspectsShow::class)->name('prospects.show');
        Route::get('/templates', TemplatesIndex::class)->name('templates.index');
        Route::get('/templates/novo', TemplatesCreate::class)->name('templates.create');
        Route::get('/templates/{template}', TemplatesEdit::class)->name('templates.edit');
    });

    Route::post('/logout', function (Request $request) {
        Auth::guard('dev')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('dev.login');
    })->name('dev.logout');
});
