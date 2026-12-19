<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentRequestController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureDocumentRequestsReady;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/dashboard');
});

// changer de langue
Route::get('/langue/{langue}', [LanguageController::class, 'change'])->name('langue');

Route::middleware('auth')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // profil (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('demandes-documents', DocumentRequestController::class)
        ->only(['index', 'create', 'store'])
        ->names('document-requests')
        ->middleware(['role:notaire|secretaire', EnsureDocumentRequestsReady::class]);

    // chacun ajoute ses routes ici, par exemple :
    // Route::resource('dossiers', DossierController::class);
});

require __DIR__.'/auth.php';
