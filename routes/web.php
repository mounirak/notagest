<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentRequestController;
use App\Http\Controllers\DocumentVersionController;
use App\Http\Controllers\DossierController;
use App\Http\Controllers\EspaceClientController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ParticipationController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureDocumentRequestsReady;
use App\Http\Middleware\EnsureDocumentVersionsReady;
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

    Route::middleware([EnsureDocumentVersionsReady::class])->group(function () {
        Route::get('/mes-documents', [DocumentVersionController::class, 'index'])
            ->middleware('role:client')->name('document-versions.client-index');

        Route::prefix('demandes-documents/{documentRequest}/versions')->name('document-versions.')->group(function () {
            Route::get('/', [DocumentVersionController::class, 'show'])
                ->middleware('role:client|notaire|secretaire')->name('show');
            Route::post('/', [DocumentVersionController::class, 'store'])
                ->middleware('role:client')->name('store');
            Route::get('/{version}/telechargement', [DocumentVersionController::class, 'download'])
                ->whereNumber('version')->middleware('role:client|notaire|secretaire')->name('download');
            Route::get('/{version}/apercu', [DocumentVersionController::class, 'preview'])
                ->whereNumber('version')->middleware('role:notaire|secretaire')->name('preview');
            Route::patch('/{version}', [DocumentVersionController::class, 'review'])
                ->whereNumber('version')->middleware('role:notaire|secretaire')->name('review');
        });
    });

    // chacun ajoute ses routes ici, par exemple :
    // Route::resource('dossiers', DossierController::class);
});

Route::middleware(['auth', 'role:notaire|secretaire'])->group(function () {
    Route::patch('clients/{client}/deactivate', [ClientController::class, 'deactivate'])->name('clients.deactivate');
    Route::resource('clients', ClientController::class);
    Route::resource('dossiers', DossierController::class);
    Route::post('dossiers/{dossier}/participations', [ParticipationController::class, 'store'])->name('participations.store');
    Route::put('dossiers/{dossier}/participations/{participation}', [ParticipationController::class, 'update'])->name('participations.update');
    Route::delete('dossiers/{dossier}/participations/{participation}', [ParticipationController::class, 'destroy'])->name('participations.destroy');
});

Route::middleware(['auth', 'role:client'])->group(function () {
    Route::get('/espace-client', [EspaceClientController::class, 'index'])->name('espace-client.index');
    Route::get('/espace-client/dossiers/{dossier}', [EspaceClientController::class, 'show'])->name('espace-client.show');
});

Route::post('/module-locale', [LanguageController::class, 'update'])->middleware(['auth', 'role:notaire|secretaire|client'])->name('module-locale.update');

require __DIR__.'/auth.php';
