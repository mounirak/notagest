<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


Route::middleware(['auth', \App\Http\Middleware\SetModuleLocale::class, 'role:notaire|secretaire'])->group(function () {
    Route::patch('clients/{client}/deactivate', [\App\Http\Controllers\ClientController::class, 'deactivate'])->name('clients.deactivate');
    Route::resource('clients', \App\Http\Controllers\ClientController::class);
    Route::resource('dossiers', \App\Http\Controllers\DossierController::class);
    Route::post('dossiers/{dossier}/participations', [\App\Http\Controllers\ParticipationController::class, 'store'])->name('participations.store');
    Route::put('dossiers/{dossier}/participations/{participation}', [\App\Http\Controllers\ParticipationController::class, 'update'])->name('participations.update');
    Route::delete('dossiers/{dossier}/participations/{participation}', [\App\Http\Controllers\ParticipationController::class, 'destroy'])->name('participations.destroy');
});

Route::middleware(['auth', \App\Http\Middleware\SetModuleLocale::class, 'role:client'])->group(function () {
    Route::get('/espace-client', [\App\Http\Controllers\EspaceClientController::class, 'index'])->name('espace-client.index');
    Route::get('/espace-client/dossiers/{dossier}', [\App\Http\Controllers\EspaceClientController::class, 'show'])->name('espace-client.show');
});

Route::post('/module-locale', [\App\Http\Controllers\ModuleLocaleController::class, 'update'])->middleware(['auth', 'role:notaire|secretaire|client'])->name('module-locale.update');

require __DIR__.'/auth.php';
