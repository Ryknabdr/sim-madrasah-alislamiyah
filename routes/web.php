<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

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
