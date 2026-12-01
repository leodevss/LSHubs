<?php

use App\Http\Controllers\AppointmentsPdfController;
use App\Http\Controllers\ClaimAccountController;
use App\Http\Controllers\QuotePdfController;
use App\Livewire\Admin\Appointments\Create as AppointmentsCreate;
use App\Livewire\Admin\Appointments\Index as AppointmentsIndex;
use App\Livewire\Admin\Appointments\Reschedule as AppointmentsReschedule;
use App\Livewire\Admin\AsaasSettings\Edit as AsaasSettingsEdit;
use App\Livewire\Admin\Auth\ForgotPassword;
use App\Livewire\Admin\Auth\Login;
use App\Livewire\Admin\Auth\ResetPassword;
use App\Livewire\Admin\Customers\Create as CustomersCreate;
use App\Livewire\Admin\Customers\Index as CustomersIndex;
use App\Livewire\Admin\Customers\Show as CustomersShow;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\DeliverySettings\Edit as DeliverySettingsEdit;
use App\Livewire\Admin\DomainSettings\Edit as DomainSettingsEdit;
use App\Livewire\Admin\HubSettings\Edit as HubSettingsEdit;
use App\Livewire\Admin\Invoices\Index as InvoicesIndex;
use App\Livewire\Admin\Leo;
use App\Livewire\Admin\Modules\Edit as ModulesEdit;
use App\Livewire\Admin\Orders\Index as OrdersIndex;
use App\Livewire\Admin\Orders\Show as OrdersShow;
use App\Livewire\Admin\Portfolio\Edit as PortfolioEdit;
use App\Livewire\Admin\Portfolio\Index as PortfolioIndex;
use App\Livewire\Admin\Products\Edit as ProductsEdit;
use App\Livewire\Admin\Products\Index as ProductsIndex;
use App\Livewire\Admin\Professionals\Edit as ProfessionalsEdit;
use App\Livewire\Admin\Professionals\Index as ProfessionalsIndex;
use App\Livewire\Admin\Profile\Edit as ProfileEdit;
use App\Livewire\Admin\Quotes\Create as QuotesCreate;
use App\Livewire\Admin\Quotes\Index as QuotesIndex;
use App\Livewire\Admin\Quotes\Show as QuotesShow;
use App\Livewire\Admin\Referrals\Index as ReferralsIndex;
use App\Livewire\Admin\ServiceOrders\Create as ServiceOrdersCreate;
use App\Livewire\Admin\ServiceOrders\Index as ServiceOrdersIndex;
use App\Livewire\Admin\ServiceOrders\Show as ServiceOrdersShow;
use App\Livewire\Admin\Services\Index as ServicesIndex;
use App\Livewire\Admin\WhatsAppSettings\Edit as WhatsAppSettingsEdit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Nivel 2 -- Area do Admin (o lojista). Registered under /admin on every
// resolved tenant host (subdomain or verified custom domain). ResolveTenant
// middleware has already bound the current tenant by this point.

Route::middleware('guest:admin')->group(function () {
    Route::get('/login', Login::class)->name('admin.login');
    Route::get('/esqueci-senha', ForgotPassword::class)->name('admin.password.request');
    Route::get('/redefinir-senha/{token}', ResetPassword::class)->name('admin.password.reset');
});

// Consumed once right after Public\Signup -- see ClaimAccountController for
// why this exists instead of a plain Auth::login() during signup.
Route::get('/claim/{user}', ClaimAccountController::class)->name('admin.claim');

Route::middleware(['auth:admin', 'ensure.admin.tenant', 'subscription.active'])->group(function () {
    Route::get('/', Dashboard::class)->name('admin.dashboard');
    Route::get('/leo', Leo::class)->name('admin.leo');
    Route::get('/customers', CustomersIndex::class)->name('admin.customers.index');
    Route::get('/customers/create', CustomersCreate::class)->name('admin.customers.create');
    Route::get('/customers/{customer}', CustomersShow::class)->name('admin.customers.show');
    Route::get('/service-orders', ServiceOrdersIndex::class)->name('admin.service-orders.index');
    Route::get('/service-orders/create', ServiceOrdersCreate::class)->name('admin.service-orders.create');
    Route::get('/service-orders/{order}', ServiceOrdersShow::class)->name('admin.service-orders.show');
    Route::get('/quotes', QuotesIndex::class)->name('admin.quotes.index');
    Route::get('/quotes/create', QuotesCreate::class)->name('admin.quotes.create');
    Route::get('/quotes/{quote}', QuotesShow::class)->name('admin.quotes.show');
    Route::get('/quotes/{quote}/pdf', QuotePdfController::class)->name('admin.quotes.pdf');
    Route::get('/invoices', InvoicesIndex::class)->name('admin.invoices.index');
    Route::get('/hub-settings', HubSettingsEdit::class)->name('admin.hub-settings.edit');
    Route::get('/dominio', DomainSettingsEdit::class)->name('admin.domain.edit');
    Route::get('/avaliacoes', \App\Livewire\Admin\Reviews\Index::class)->name('admin.reviews.index');
    Route::get('/portfolio', PortfolioIndex::class)->name('admin.portfolio.index');
    Route::get('/portfolio/{item}', PortfolioEdit::class)->name('admin.portfolio.edit');
    Route::get('/modulos', ModulesEdit::class)->name('admin.modules.edit');
    Route::get('/agendamentos', AppointmentsIndex::class)->name('admin.appointments.index');
    Route::get('/agendamentos/novo', AppointmentsCreate::class)->name('admin.appointments.create');
    Route::get('/agendamentos/pdf', AppointmentsPdfController::class)->name('admin.appointments.pdf');
    Route::get('/agendamentos/{appointment}/remarcar', AppointmentsReschedule::class)->name('admin.appointments.reschedule');
    Route::get('/servicos', ServicesIndex::class)->name('admin.services.index');
    Route::get('/profissionais', ProfessionalsIndex::class)->name('admin.professionals.index');
    Route::get('/profissionais/{professional}', ProfessionalsEdit::class)->name('admin.professionals.edit');
    Route::get('/produtos', ProductsIndex::class)->name('admin.products.index');
    Route::get('/produtos/{product}', ProductsEdit::class)->name('admin.products.edit');
    Route::get('/pedidos', OrdersIndex::class)->name('admin.orders.index');
    Route::get('/pedidos/{order}', OrdersShow::class)->name('admin.orders.show');
    Route::get('/entrega', DeliverySettingsEdit::class)->name('admin.delivery-settings.edit');
    Route::get('/asaas', AsaasSettingsEdit::class)->name('admin.asaas.edit');
    Route::get('/whatsapp', WhatsAppSettingsEdit::class)->name('admin.whatsapp.edit');
    Route::get('/indique-e-ganhe', ReferralsIndex::class)->name('admin.referrals.index');
    Route::get('/profile', ProfileEdit::class)->name('admin.profile.edit');
    Route::get('/configuracoes', \App\Livewire\Admin\Settings\Index::class)->name('admin.settings.index');

    Route::post('/logout', function (Request $request) {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    })->name('admin.logout');
});
