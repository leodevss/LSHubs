<?php

use App\Http\Controllers\AsaasWebhookController;
use App\Livewire\Portal\Auth\CpfLogin;
use App\Livewire\Portal\Catalog\Index as CatalogIndex;
use App\Livewire\Portal\Contract;
use App\Livewire\Portal\Dashboard;
use App\Livewire\Portal\Hub;
use App\Livewire\Portal\Invoices\Index as InvoicesIndex;
use App\Livewire\Portal\Invoices\Show as InvoicesShow;
use App\Livewire\Portal\Orders\Index as OrdersIndex;
use App\Livewire\Portal\Orders\Show as OrdersShow;
use App\Livewire\Portal\Portfolio\Index as PortfolioIndex;
use App\Livewire\Portal\Profile\Edit as ProfileEdit;
use App\Livewire\Portal\Scheduling\Index as SchedulingIndex;
use App\Livewire\Portal\ServiceOrders\Index as ServiceOrdersIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Nivel 3 -- Area do Cliente Final. This is the white-label storefront: it
// sits at the ROOT of the tenant host (no visible LSHubs branding), not
// under a path prefix.

// Public Hub Digital landing page -- no guard. Visitors see the lojista's
// enabled buttons (address, quick-quote, client area) before ever logging in.
Route::get('/', Hub::class)->name('portal.hub');

// Deliberately public (no auth:portal) -- letting a visitor browse services,
// professionals and open times before asking who they are lowers friction;
// Scheduling\Index only asks for CPF (and creates the account inline if
// needed) at the moment they actually pick a slot to confirm.
Route::get('/agendamento', SchedulingIndex::class)->name('portal.scheduling.index');
// Link do lembrete da véspera (assinado, sem login): confirmar presença ou remarcar.
Route::get('/horario/{appointment}/{token}', \App\Livewire\Portal\AppointmentRespond::class)->name('portal.appointment.respond');

// Same rationale as scheduling above: browsing the catalog and building a
// cart is free; Catalog\Index only asks who you are at the moment you
// actually finalize the order.
Route::get('/catalogo', CatalogIndex::class)->name('portal.catalog.index');

// Public, no auth -- a portfolio only exists to be shown off to whoever
// clicks the Hub button, same as the catalog/scheduling browsing above.
Route::get('/portfolio', PortfolioIndex::class)->name('portal.portfolio.index');

// Asaas posts here directly (no browser, no CSRF token) -- excluded from
// CSRF verification in bootstrap/app.php. Its own asaas-access-token header
// is the auth mechanism, checked inside the controller.
Route::post('/webhooks/asaas', [AsaasWebhookController::class, 'handle'])->name('webhooks.asaas');

Route::middleware('guest:portal')->group(function () {
    Route::get('/login', CpfLogin::class)->name('portal.login');
});

Route::middleware('auth:portal')->group(function () {
    Route::get('/area', Dashboard::class)->name('portal.dashboard');
    Route::get('/invoices', InvoicesIndex::class)->name('portal.invoices.index');
    Route::get('/invoices/{invoice}', InvoicesShow::class)->name('portal.invoices.show');
    Route::get('/servicos', ServiceOrdersIndex::class)->name('portal.service-orders.index');
    Route::get('/pedidos', OrdersIndex::class)->name('portal.orders.index');
    Route::get('/pedidos/{order}', OrdersShow::class)->name('portal.orders.show');
    Route::get('/contrato', Contract::class)->name('portal.contract');
    Route::get('/minha-conta', ProfileEdit::class)->name('portal.profile.edit');

    Route::post('/logout', function (Request $request) {
        Auth::guard('portal')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.hub');
    })->name('portal.logout');
});
