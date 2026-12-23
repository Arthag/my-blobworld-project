<?php

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'appName' => config('app.name'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('home');

// Milestone 2 prototype with hard-coded data. Not available in production.
if (app()->environment(['local', 'testing'])) {
    Route::get('/prototype/blobs', fn () => Inertia::render('Prototype/Blobs'))
        ->name('prototype.blobs');
}
