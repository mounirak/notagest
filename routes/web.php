<?php

use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\ActeController;
use App\Http\Controllers\ActePublicationController;
use App\Http\Controllers\ActTemplateController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ConsumableController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\InterventionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentRequestController;
use App\Http\Controllers\DocumentVersionController;
use App\Http\Controllers\DossierController;
use App\Http\Controllers\EmployeController;
use App\Http\Controllers\FichePaieController;
use App\Http\Controllers\EspaceClientController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\NotarySignatureController;
use App\Http\Controllers\ParticipationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SaleDeedPdfController;
use App\Http\Controllers\CompteController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ClientPaymentController;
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

    Route::prefix('profil/signature')->middleware('role:notaire')->name('profile.signature.')->group(function () {
        Route::get('/', [NotarySignatureController::class, 'edit'])->name('edit');
        Route::put('/', [NotarySignatureController::class, 'update'])->name('update');
        Route::delete('/', [NotarySignatureController::class, 'destroy'])->name('destroy');
    });

    Route::resource('modeles-actes', ActTemplateController::class)
        ->parameters(['modeles-actes' => 'template'])
        ->names('templates')->except(['show', 'destroy'])
        ->middleware('role:notaire|secretaire');

    Route::middleware('role:notaire|secretaire')->group(function () {
        Route::get('actes/vente/apercu/{dossier}', [ActeController::class, 'salePreview'])
            ->whereNumber('dossier')->name('actes.sale-preview');
        Route::get('actes/{acte}/pdf/{locale}', SaleDeedPdfController::class)
            ->whereIn('locale', ['fr', 'en', 'ar'])->name('actes.pdf');
        Route::get('actes/{acte}/traductions/{locale}', [ActeController::class, 'editTranslation'])
            ->whereIn('locale', ['fr', 'en', 'ar'])->name('actes.translation.edit');
        Route::post('actes/{acte}/traductions/automatique', [ActeController::class, 'translateAutomatically'])
            ->name('actes.translation.auto');
        Route::put('actes/{acte}/traductions/{locale}', [ActeController::class, 'updateTranslation'])
            ->whereIn('locale', ['fr', 'en', 'ar'])->name('actes.translation.update');
        Route::resource('actes', ActeController::class)->except('destroy');
    });

    Route::prefix('actes/{acte}')->middleware('role:notaire')->name('actes.')->group(function () {
        Route::post('/valider', [ActeController::class, 'validateDraft'])->name('validate');
        Route::post('/rouvrir', [ActeController::class, 'reopen'])->name('reopen');
        Route::post('/signer', [ActeController::class, 'sign'])->name('sign');
        Route::get('/publication', [ActePublicationController::class, 'edit'])->name('publication.edit');
        Route::put('/publication', [ActePublicationController::class, 'update'])->name('publication.update');
    });

    Route::resource('demandes-documents', DocumentRequestController::class)
        ->only(['index', 'create', 'store'])
        ->names('document-requests')
        ->middleware(['role:notaire|secretaire', EnsureDocumentRequestsReady::class]);

    Route::middleware([EnsureDocumentVersionsReady::class])->group(function () {
        Route::get('/mes-documents', [DocumentVersionController::class, 'index'])
            ->middleware('role:client')->name('document-versions.client-index');
        Route::get('/mes-documents/actes/{acte}/pdf/{locale}', [ActePublicationController::class, 'pdf'])
            ->whereNumber('acte')->whereIn('locale', ['fr', 'en', 'ar'])
            ->middleware('role:client')->name('actes.published.pdf');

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

// ===== NOTAIRE + SECRÉTAIRE =====
// modules des autres membres : clients, dossiers, participations (Mounir),
// paiements (Doha). Pièces et actes (Marieme) sont plus haut avec role:notaire|secretaire.
Route::middleware(['auth', 'role:notaire|secretaire'])->group(function () {
    Route::patch('clients/{client}/deactivate', [ClientController::class, 'deactivate'])->name('clients.deactivate');
    Route::resource('clients', ClientController::class);
    Route::resource('dossiers', DossierController::class);
    Route::post('dossiers/{dossier}/participations', [ParticipationController::class, 'store'])->name('participations.store');
    Route::put('dossiers/{dossier}/participations/{participation}', [ParticipationController::class, 'update'])->name('participations.update');
    Route::delete('dossiers/{dossier}/participations/{participation}', [ParticipationController::class, 'destroy'])->name('participations.destroy');
    // ===== MODULE PAIEMENTS =====


    Route::get('/paiements', [PaymentController::class, 'index'])
        ->name('payments.index');

    Route::get('/paiements/create', [PaymentController::class, 'create'])
        ->name('payments.create');

    Route::post('/paiements', [PaymentController::class, 'store'])
        ->name('payments.store');

    Route::patch('/paiements/{payment}/annuler', [PaymentController::class, 'cancel'])
        ->name('payments.cancel');
        Route::get('/paiements/{payment}/recu', [PaymentController::class, 'receipt'])
    ->name('payments.receipt');
});

Route::middleware(['auth', 'role:client'])->group(function () {
    Route::get('/espace-client', [EspaceClientController::class, 'index'])->name('espace-client.index');
    Route::get('/espace-client/dossiers/{dossier}', [EspaceClientController::class, 'show'])->name('espace-client.show');
    Route::get('/mon-espace/paiements', [ClientPaymentController::class, 'index'])
    ->name('client.payments.index');

    Route::get('/mon-espace/paiements/{payment}/recu', [ClientPaymentController::class, 'receipt'])
        ->name('client.payments.receipt');
    Route::post('/documents/{documentRequest}/upload', [EspaceClientController::class, 'upload'])->name('documents.upload');
    Route::post('/espace-client/documents/{documentRequest}/upload',[EspaceClientController::class, 'upload'])
        ->name('espace-client.documents.upload')
        ->middleware(['auth', 'role:client']);
});

Route::post('/module-locale', [LanguageController::class, 'update'])->middleware(['auth', 'role:notaire|secretaire|client'])->name('module-locale.update');

// ===== NOTAIRE SEULEMENT (Abdelhadi) : personnel, absences, paie, comptes =====
// un autre rôle reçoit une erreur 403
Route::middleware(['auth', 'role:notaire'])->group(function () {
    // pages provisoires, remplacées par les contrôleurs dans les tâches suivantes
    // personnel (F13)
    Route::resource('employes', EmployeController::class)->except(['destroy']);
    Route::patch('employes/{employe}/sortie', [EmployeController::class, 'sortie'])->name('employes.sortie');
    Route::post('employes/{employe}/salaires', [EmployeController::class, 'ajouterSalaire'])->name('employes.salaires.store');

    // absences et congés (F14)
    Route::resource('absences', AbsenceController::class)->only(['index', 'create', 'store']);
    Route::patch('absences/{absence}/accorder', [AbsenceController::class, 'accorder'])->name('absences.accorder');
    Route::patch('absences/{absence}/refuser', [AbsenceController::class, 'refuser'])->name('absences.refuser');
    // paie (F15, F16) : adresse /paie, noms de route fiches-paie.*
    Route::resource('paie', FichePaieController::class)
        ->only(['index', 'create', 'store', 'show'])
        ->names('fiches-paie')
        ->parameters(['paie' => 'fichePaie']);
    Route::post('paie/{fichePaie}/lignes', [FichePaieController::class, 'ajouterLigne'])->name('fiches-paie.lignes.store');
    Route::delete('paie/{fichePaie}/lignes/{ligne}', [FichePaieController::class, 'supprimerLigne'])->name('fiches-paie.lignes.destroy');
    Route::patch('paie/{fichePaie}/valider', [FichePaieController::class, 'valider'])->name('fiches-paie.valider');
    Route::patch('paie/{fichePaie}/payer', [FichePaieController::class, 'payer'])->name('fiches-paie.payer');
    Route::view('/comptes', 'bientot')->name('comptes.index');

    // ===== MODULE ÉQUIPEMENTS =====
    Route::resource('equipements', AssetController::class)
        ->parameters(['equipements' => 'equipement'])
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);

    Route::post('equipements/{equipement}/move', [AssetController::class, 'move'])
        ->name('assets.move');

    // Incidents
    Route::post('incidents', [IncidentController::class, 'store'])
        ->name('incidents.store');
    Route::post('incidents/{incident}/decide', [IncidentController::class, 'decide'])
        ->middleware('role:notaire')
        ->name('incidents.decide');
    Route::get('incidents/{incident}/photo', [IncidentController::class, 'photo'])
        ->name('incidents.photo');

    // Interventions
    Route::patch('interventions/{intervention}', [InterventionController::class, 'update'])
        ->name('interventions.update');
    Route::post('interventions/{intervention}/close', [InterventionController::class, 'close'])
        ->middleware('role:notaire')
        ->name('interventions.close');

    // Consommables
    Route::post('consommables', [ConsumableController::class, 'store'])
        ->name('consommables.store');
    Route::patch('consommables/{consommable}', [ConsumableController::class, 'update'])
        ->name('consommables.update');
    Route::post('consommables/{consommable}/movement', [ConsumableController::class, 'movement'])
        ->name('consommables.movement');

    Route::get('/dashboard/export', [DashboardController::class, 'export'])
        ->name('dashboard.export');
    // comptes (F01)
    Route::get('comptes', [CompteController::class, 'index'])->name('comptes.index');
    Route::get('comptes/create', [CompteController::class, 'create'])->name('comptes.create');
    Route::post('comptes', [CompteController::class, 'store'])->name('comptes.store');
    Route::patch('comptes/{user}/etat', [CompteController::class, 'changerEtat'])->name('comptes.etat');
});




require __DIR__.'/auth.php';
