<?php

use App\Http\Controllers\CspReportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

// Część aplikacji z danymi: zalogowany, potwierdzony e-mail, skonfigurowany drugi składnik.
// Uprawnienia do konkretnych danych sprawdzają polityki (app/Policies) w każdym kontrolerze/komponencie.
Route::middleware(['auth', 'verified', '2fa'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

// Raporty naruszeń CSP z przeglądarek (bez CSRF, z limitem żądań).
Route::post('csp-report', CspReportController::class)
    ->middleware('throttle:20,1')
    ->name('csp.report');

require __DIR__.'/settings.php';
