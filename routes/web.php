<?php

use App\Http\Controllers\LabelController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/labels', [LabelController::class, 'index'])->name('labels.index');
    Route::get('/labels/create', [LabelController::class, 'create'])->name('labels.create');
    Route::post('/labels', [LabelController::class, 'store'])->name('labels.store');
    Route::get('/labels/{label}', [LabelController::class, 'show'])->name('labels.show');
    Route::post('/labels', [LabelController::class, 'store'])->middleware('throttle:10,1')->name('labels.store');
});

require __DIR__.'/auth.php';
