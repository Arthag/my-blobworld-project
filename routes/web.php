<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BlobController;
use App\Http\Controllers\BlobMoveController;
use App\Http\Controllers\BlobReleaseController;
use App\Http\Controllers\BreedingController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\HabitatPagesController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('blobs.index');
    }

    return Inertia::render('Welcome');
})->name('home');

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1');
});

// The Nursery is part of the Breeding page.
Route::redirect('/nursery', '/breeding', 301);

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/blobs', [BlobController::class, 'index'])->name('blobs.index');
    Route::post('/blobs/{blob}/move', BlobMoveController::class)->name('blobs.move');
    Route::post('/blobs/{blob}/release', BlobReleaseController::class)->name('blobs.release');
    Route::get('/breeding', [BreedingController::class, 'index'])->name('breeding.index');
    Route::post('/breeding', [BreedingController::class, 'store'])->name('breeding.store');
    Route::post('/breeding/{session}/collect', [BreedingController::class, 'collect'])->name('breeding.collect');
    Route::get('/community', [CommunityController::class, 'index'])->name('community.index');
    Route::post('/community/offers', [CommunityController::class, 'publish'])->name('community.publish');
    Route::delete('/community/offers/{offer}', [CommunityController::class, 'withdraw'])->name('community.withdraw');
    Route::post('/community/offers/{offer}/breed', [CommunityController::class, 'breed'])->name('community.breed');
    Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
    Route::post('/shop/{product}/purchase', [ShopController::class, 'purchase'])->name('shop.purchase');
    Route::get('/achievements', [AchievementController::class, 'index'])->name('achievements.index');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/boxes', [HabitatPagesController::class, 'boxes'])->name('boxes.index');
    Route::get('/field', [HabitatPagesController::class, 'field'])->name('field.index');
});

// Milestone 2 prototype with hard-coded data. Not available in production.
if (app()->environment(['local', 'testing'])) {
    Route::get('/prototype/blobs', fn () => Inertia::render('Prototype/Blobs'))
        ->name('prototype.blobs');
}
