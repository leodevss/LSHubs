<?php

use App\Livewire\Professional\Auth\ForgotPassword;
use App\Livewire\Professional\Auth\Login;
use App\Livewire\Professional\Auth\ResetPassword;
use App\Livewire\Professional\Schedule\Index as ScheduleIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Nivel 2.5 -- Area do Profissional. Registered under /profissional on
// every resolved tenant host. Read-only: só a agenda do próprio dia, sem
// dados financeiros nem configurações -- essas continuam só no Nivel 2
// (Admin, routes/admin.php).

Route::middleware('guest:professional')->group(function () {
    Route::get('/login', Login::class)->name('professional.login');
    Route::get('/esqueci-senha', ForgotPassword::class)->name('professional.password.request');
    Route::get('/redefinir-senha/{token}', ResetPassword::class)->name('professional.password.reset');
});

Route::middleware(['auth:professional', 'ensure.admin.tenant'])->group(function () {
    Route::get('/', ScheduleIndex::class)->name('professional.schedule');

    Route::post('/logout', function (Request $request) {
        Auth::guard('professional')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('professional.login');
    })->name('professional.logout');
});
