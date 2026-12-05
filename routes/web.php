<?php

use App\Core\AuthRbac\Http\Controllers\LoginController;
use App\Core\AuthRbac\Http\Controllers\PasswordResetRequestController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Temporary Welcome route for CORE-TSK-01; replaced by PublicHomeController in routes/public.php during PUB-TSK-03.
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'appName' => config('app.name'),
        'timezone' => config('app.timezone'),
    ]);
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::post('/password-reset-requests', [PasswordResetRequestController::class, 'store'])
        ->name('password-reset-requests.store');
});

Route::middleware(['auth', 'active_user'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Temporary Phase 0 Dashboard placeholder until PUB-TSK-04 replaces it with DashboardController.
    Route::get('/dashboard', fn () => Inertia::render('Dashboard/Index'))->name('dashboard');

    // Minimal Core admin entry probe protected by Spatie role middleware.
    Route::middleware(['role:admin'])->get('/admin', fn () => redirect()->route('dashboard'))->name('admin.entry');
});

require __DIR__.'/academic.php';
require __DIR__.'/attendance.php';
require __DIR__.'/finance.php';
require __DIR__.'/public.php';
