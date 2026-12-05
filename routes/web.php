<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Temporary Welcome route for CORE-TSK-01; replaced by PublicHomeController in routes/public.php during PUB-TSK-03.
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'appName' => config('app.name'),
        'timezone' => config('app.timezone'),
    ]);
})->name('home');

require __DIR__.'/academic.php';
require __DIR__.'/attendance.php';
require __DIR__.'/finance.php';
require __DIR__.'/public.php';
