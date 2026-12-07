<?php

use App\Core\AuthRbac\Http\Controllers\AdminUserRbacController;
use App\Core\AuthRbac\Http\Controllers\LoginController;
use App\Core\AuthRbac\Http\Controllers\PasswordResetRequestController;
use App\Core\AuthRbac\Http\Controllers\ProfileController;
use App\Core\Settings\Http\Controllers\AdminSettingsController;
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

    Route::middleware(['permission:core.profile.update'])->group(function (): void {
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    });

    // Minimal Core admin entry probe protected by Spatie role middleware.
    Route::middleware(['role:admin'])->get('/admin', fn () => redirect()->route('dashboard'))->name('admin.entry');

    Route::middleware(['role:admin', 'permission:core.users.manage'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::get('/users', [AdminUserRbacController::class, 'index'])->name('users.index');
            Route::post('/users', [AdminUserRbacController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [AdminUserRbacController::class, 'update'])->name('users.update');
            Route::patch('/users/{user}/reset-password', [AdminUserRbacController::class, 'resetPassword'])->name('users.reset-password');
            Route::patch('/users/{user}/toggle-active', [AdminUserRbacController::class, 'toggleActive'])->name('users.toggle-active');
            Route::patch('/password-reset-requests/{passwordResetRequest}/resolve', [AdminUserRbacController::class, 'resolveResetRequest'])
                ->name('password-reset-requests.resolve');
        });

    Route::middleware(['role:admin', 'permission:core.settings.manage'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::get('/settings', [AdminSettingsController::class, 'show'])->name('settings.show');
            Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
        });
});

require __DIR__.'/academic.php';
require __DIR__.'/attendance.php';
require __DIR__.'/finance.php';
require __DIR__.'/public.php';
