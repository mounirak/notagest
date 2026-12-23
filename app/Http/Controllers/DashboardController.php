<?php

namespace App\Http\Controllers;

use App\Models\Absence;
use App\Models\Asset;
use App\Models\Consumable;
use App\Models\DocumentRequest;
use App\Models\DocumentVersion;
use App\Models\Dossier;
use App\Models\Employe;
use App\Models\FichePaie;
use App\Models\Incident;
use App\Models\Intervention;
use App\Models\Participation;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        if ($user->hasRole('notaire')) {
            return $this->notaireDashboard($request);
        }

        if ($user->hasRole('secretaire')) {
            return $this->secretaireDashboard(); // ✅ appelle la méthode avec variables
        }

        if ($user->hasRole('client')) {
            return redirect()->route('espace-client.index');
        }

        abort(403);
    }

    // =========================================================
    // DASHBOARD SECRÉTAIRE
    // =========================================================
    private function secretaireDashboard()
    {
        // --- Dossiers à compléter ---
        $dossiersACompleter = 0;
        if (Schema::hasTable('document_requests')) {
            $dossiersACompleter = DocumentRequest::whereIn('status', ['pending', 'rejected'])
                ->with('participation')
                ->get()
                ->pluck('participation.dossier_id')
                ->filter()
                ->unique()
                ->count();
        }
        if ($dossiersACompleter === 0 && Schema::hasTable('dossiers')) {
            $dossiersACompleter = Dossier::where('statut', 'ouvert')->count();
        }

        // --- Pièces à contrôler ---
        $piecesAControlerCount = 0;
        $piecesAControlerList = collect();

        if (Schema::hasTable('document_requests') && Schema::hasTable('document_versions')) {
            $base = DocumentRequest::with(['participation.client', 'participation.dossier', 'versions'])
                ->whereHas('versions', fn ($q) => $q->whereNull('reviewed_at'));

            $piecesAControlerCount = (clone $base)->count();
            $piecesAControlerList = (clone $base)->latest('updated_at')->take(3)->get();
        } elseif (Schema::hasTable('document_versions')) {
            $piecesAControlerCount = DocumentVersion::whereNull('reviewed_at')->count();
        }

        // --- Paiements à enregistrer ---
        $participations = Participation::with(['dossier', 'client'])
            ->withSum([
                'payments as total_paye' => fn ($q) => $q->where('statut', 'valide'),
            ], 'montant')
            ->get()
            ->filter(fn ($p) => ((float) $p->montant_du - (float) ($p->total_paye ?? 0)) > 0);

        $paiementsAEnregistrerCount = $participations->count();
        $paiementsAEnregistrerList = $participations->take(3)->values();

        // --- Incidents ouverts ---
        $incidentsOuvertsCount = Schema::hasTable('incidents')
            ? Incident::ouvert()->count()
            : 0;

        // --- Consommables ---
        $consommables = Schema::hasTable('consumables')
            ? Consumable::orderByRaw('stock <= threshold DESC')->orderBy('name')->take(4)->get()
            : collect();

        // --- Dernier incident ouvert ---
        $dernierIncident = Schema::hasTable('incidents')
            ? Incident::with(['asset', 'reporter'])->ouvert()->latest('created_at')->first()
            : null;

        return view('dashboard.secretaire', compact(
            'dossiersACompleter',
            'piecesAControlerCount',
            'piecesAControlerList',
            'paiementsAEnregistrerCount',
            'paiementsAEnregistrerList',
            'incidentsOuvertsCount',
            'consommables',
            'dernierIncident'
        ));
    }

    // =========================================================
    // DASHBOARD NOTAIRE (déjà en place)
    // =========================================================
    private function notaireDashboard(Request $request)
    {
        $monthParam = $request->input('month', now()->format('Y-m'));
        $date = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        $start = $date->copy()->startOfMonth();
        $end = $date->copy()->endOfMonth();
        $prevStart = $start->copy()->subMonth()->startOfMonth();
        $prevEnd = $prevStart->copy()->endOfMonth();

        // À TRAITER
        $actesAValider = 0;
        if (Schema::hasTable('actes') && Schema::hasColumn('actes', 'statut')) {
            $actesAValider = \DB::table('actes')->where('statut', 'en_attente')->count();
        }

        $piecesAVerifier = Schema::hasTable('document_versions')
            ? DocumentVersion::whereNull('reviewed_at')->count()
            : 0;

        $pretsASigner = Dossier::where('statut', 'en_cours')->count();

        $incidentsOuverts = Schema::hasTable('incidents')
            ? Incident::ouvert()->count()
            : 0;

        // SALAIRES
        $fichesMois = collect();
        if (Schema::hasTable('fiches_paie')) {
            $fichesMois = FichePaie::with('lignes')
                ->whereYear('mois', $date->year)
                ->whereMonth('mois', $date->month)
                ->get();
        }

        $validesPayes = 0;
        $payes = 0;
        $brouillons = 0;
        foreach ($fichesMois as $f) {
            $st = strtolower($f->statut);
            $net = $f->net();
            if (in_array($st, ['validee', 'valide', 'payee', 'paye'])) $validesPayes += $net;
            if (in_array($st, ['payee', 'paye'])) $payes += $net;
            if ($st === 'brouillon') $brouillons++;
        }
        $paieARegler = max(0, $validesPayes - $payes);
        $salaires = [
            'valides_payes' => $validesPayes,
            'payes' => $payes,
            'reste' => $paieARegler,
            'brouillons' => $brouillons,
        ];

        // FINANCES
        $encaisseMois = Payment::where('statut', 'valide')
            ->whereBetween('date_paiement', [$start, $end])
            ->sum('montant');

        $encaissePrecedent = Payment::where('statut', 'valide')
            ->whereBetween('date_paiement', [$prevStart, $prevEnd])
            ->sum('montant');

        $evolutionEncaissement = $encaissePrecedent > 0
            ? round((($encaisseMois - $encaissePrecedent) / $encaissePrecedent) * 100)
            : 0;

        $participations = Participation::withSum([
            'payments as total_paye' => fn ($q) => $q->where('statut', 'valide'),
        ], 'montant')->get();

        $soldeRestant = $participations->sum(
            fn ($p) => max(0, (float) $p->montant_du - (float) ($p->total_paye ?? 0))
        );

        $dossiersAvecSolde = $participations
            ->filter(fn ($p) => ((float) $p->montant_du - (float) ($p->total_paye ?? 0)) > 0)
            ->pluck('dossier_id')
            ->unique()
            ->count();

        // DOSSIERS
        $ouvertsMois = Dossier::whereBetween('ouvert_le', [$start, $end])->count();
        $ouvertsPrecedent = Dossier::whereBetween('ouvert_le', [$prevStart, $prevEnd])->count();
        $evolutionOuverts = $ouvertsMois - $ouvertsPrecedent;

        $dossiersParStatut = Dossier::selectRaw('statut, count(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        $dossiersProches = Dossier::withCount('participations')
            ->whereIn('statut', ['ouvert', 'en_cours'])
            ->latest('updated_at')
            ->take(4)
            ->get()
            ->map(function ($d) {
                $total = 5;
                $ok = 0;
                if ($d->notaire_id) $ok++;
                if ($d->participations_count > 0) $ok += 2;
                if ($d->statut === 'en_cours') $ok++;

                if (Schema::hasTable('document_requests')) {
                    $pending = \DB::table('document_requests')
                        ->join('participations', 'participations.id', '=', 'document_requests.participation_id')
                        ->where('participations.dossier_id', $d->id)
                        ->whereIn('document_requests.status', ['pending', 'submitted', 'rejected'])
                        ->count();
                    if ($pending === 0) $ok++;
                }

                $ok = min($ok, $total);
                $pct = $total > 0 ? round(($ok / $total) * 100) : 0;
                $color = $pct >= 80 ? 'bg-success' : ($pct >= 50 ? 'bg-warning' : 'bg-danger');

                return [
                    'reference' => $d->reference,
                    'objet' => $d->objet,
                    'ok' => $ok,
                    'total' => $total,
                    'pct' => $pct,
                    'color' => $color,
                    'subtitle' => $ok >= $total ? 'Tout est prêt' : 'Manque : ' . ($total - $ok) . ' condition(s)',
                ];
            });

        // ÉQUIPEMENTS
        $biensIndisponibles = Schema::hasTable('assets')
            ? Asset::indisponible()->count()
            : 0;

        $articlesSousSeuil = Schema::hasTable('consumables')
            ? Consumable::sousSeuil()->count()
            : 0;

        $coutInterventions = Schema::hasTable('interventions')
            ? Intervention::whereBetween('closed_at', [$start, $end])->sum('real_cost')
            : 0;

        // PERSONNEL
        $effectifActif = Schema::hasTable('employes')
            ? Employe::where('statut', 'actif')->count()
            : 0;

        $absentsAujourdhui = Schema::hasTable('absences')
            ? Absence::where('decision', 'accorde')
                ->whereDate('date_debut', '<=', today())
                ->whereDate('date_fin', '>=', today())
                ->count()
            : 0;

        // ACTIVITÉ RÉCENTE
        $events = collect();

        if (Schema::hasTable('payments')) {
            Payment::with(['participation.client'])
                ->latest('created_at')->take(2)->get()
                ->each(function ($p) use ($events) {
                    $events->push([
                        'text' => 'Paiement reçu : ' . $p->reference
                            . ($p->participation?->client ? ' — ' . $p->participation->client->display_name : '')
                            . ' — ' . number_format($p->montant, 0, ',', ' ') . ' DH',
                        'date' => $p->created_at,
                    ]);
                });
        }

        if (Schema::hasTable('incidents')) {
            Incident::with('asset')->latest('created_at')->take(2)->get()
                ->each(function ($i) use ($events) {
                    $events->push([
                        'text' => 'Incident déclaré sur ' . ($i->asset?->designation ?? 'un bien')
                            . ' — ' . $i->reference,
                        'date' => $i->created_at,
                    ]);
                });
        }

        if (Schema::hasTable('document_versions')) {
            DocumentVersion::latest('created_at')->take(2)->get()
                ->each(function ($dv) use ($events) {
                    $events->push([
                        'text' => 'Pièce déposée : ' . $dv->original_name,
                        'date' => $dv->created_at,
                    ]);
                });
        }

        if (Schema::hasTable('fiches_paie')) {
            FichePaie::with('employe')->latest('created_at')->take(1)->get()
                ->each(function ($f) use ($events) {
                    $events->push([
                        'text' => 'Fiche de paie ' . ($f->employe?->nomComplet() ?? '')
                            . ' — ' . Carbon::parse($f->mois)->translatedFormat('F Y'),
                        'date' => $f->created_at,
                    ]);
                });
        }

        $activiteRecente = $events->sortByDesc('date')->take(5)->values();

        return view('dashboard.notaire', compact(
            'date',
            'actesAValider',
            'piecesAVerifier',
            'pretsASigner',
            'paieARegler',
            'encaisseMois',
            'evolutionEncaissement',
            'soldeRestant',
            'dossiersAvecSolde',
            'ouvertsMois',
            'evolutionOuverts',
            'biensIndisponibles',
            'incidentsOuverts',
            'dossiersProches',
            'activiteRecente',
            'dossiersParStatut',
            'salaires',
            'effectifActif',
            'absentsAujourdhui',
            'articlesSousSeuil',
            'coutInterventions'
        ));
    }
}