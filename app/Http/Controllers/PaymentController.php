<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Participation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    /**
     * Dashboard + Historique des paiements.
     */
    public function index()
    {
        $payments = Payment::with([
            'participation.client',
            'participation.dossier',
            'auteur',
        ])
            ->latest('date_paiement')
            ->paginate(10);

        $encaisseMois = Payment::where('statut', 'valide')
            ->whereMonth('date_paiement', now()->month)
            ->whereYear('date_paiement', now()->year)
            ->sum('montant');

        $recusAnnules = Payment::where('statut', 'annule')->count();

        $participations = Participation::withSum([
            'payments as total_paye' => function ($query) {
                $query->where('statut', 'valide');
            }
        ], 'montant')->get();

        $resteDu = $participations->sum(function ($participation) {
            $totalPaye = (float) ($participation->total_paye ?? 0);

            return max(
                0,
                (float) $participation->montant_du - $totalPaye
            );
        });

        // Participations actives pour le formulaire "Nouveau règlement"
        $participationsForm = Participation::with(['client', 'dossier'])
            ->withSum([
                'payments as total_paye' => function ($query) {
                    $query->where('statut', 'valide');
                }
            ], 'montant')
            ->whereHas('client', function ($query) {
                $query->where('is_active', true);
            })
            ->orderByDesc('id')
            ->get();

        return view('payments.index', compact(
            'payments',
            'encaisseMois',
            'recusAnnules',
            'resteDu',
            'participationsForm'
        ));
    }

    /**
     * Formulaire standalone (page dédiée).
     */
    public function create()
    {
        $participations = Participation::with(['client', 'dossier'])
            ->withSum([
                'payments as total_paye' => function ($query) {
                    $query->where('statut', 'valide');
                }
            ], 'montant')
            ->whereHas('client', function ($query) {
                $query->where('is_active', true);
            })
            ->orderByDesc('id')
            ->get();

        return view('payments.create', compact('participations'));
    }

    /**
     * Enregistrer un nouveau paiement.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'participation_id' => 'required|exists:participations,id',
            'montant'          => 'required|numeric|gt:0',
            'date_paiement'    => 'required|date',
            'mode_paiement'    => 'required|in:especes,cheque,virement',
        ]);

        $payment = DB::transaction(function () use ($data) {

            $participation = Participation::whereKey(
                $data['participation_id']
            )->lockForUpdate()->firstOrFail();

            if (!$participation->client()->where('is_active', true)->exists()) {
                throw ValidationException::withMessages([
                    'participation_id' => 'Ce client est inactif.',
                ]);
            }

            $totalPaye = $participation->payments()
                ->where('statut', 'valide')
                ->sum('montant');

            $reste = max(
                0,
                (float) $participation->montant_du - (float) $totalPaye
            );

            if ((float) $data['montant'] > $reste) {
                throw ValidationException::withMessages([
                    'montant' => 'Le montant dépasse le solde restant de '
                        . number_format($reste, 2, ',', ' ')
                        . ' DH.',
                ]);
            }

            return Payment::create([
                'reference'        => 'REC-' . now()->format('Y') . '-'
                    . strtoupper((string) Str::uuid()),
                'participation_id' => $participation->id,
                'montant'          => $data['montant'],
                'date_paiement'    => $data['date_paiement'],
                'mode_paiement'    => $data['mode_paiement'],
                'statut'           => 'valide',
                'created_by'       => auth()->id(),
            ]);
        });

        return redirect()
            ->route('payments.index')
            ->with('success', 'Paiement enregistré avec succès : '
                . $payment->reference);
    }

    /**
     * Annuler un paiement (notaire uniquement).
     */
    public function cancel(Request $request, Payment $payment)
    {
        abort_unless(auth()->user()->hasRole('notaire'), 403);

        $data = $request->validate([
            'motif_annulation' => 'required|string|min:5|max:1000',
        ]);

        DB::transaction(function () use ($payment, $data) {

            $payment = Payment::whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payment->statut !== 'valide') {
                throw ValidationException::withMessages([
                    'payment' => 'Ce paiement est déjà annulé.',
                ]);
            }

            $payment->update([
                'statut'           => 'annule',
                'motif_annulation' => $data['motif_annulation'],
                'annule_par'       => auth()->id(),
                'annule_le'        => now(),
            ]);
        });

        return redirect()
            ->route('payments.index')
            ->with('success', 'Paiement annulé avec succès.');
    }
        /**
     * Générer le reçu PDF d'un paiement.
     */
    public function receipt(Payment $payment)
    {
        abort_unless(
            auth()->user()->hasAnyRole(['notaire', 'secretaire']),
            403
        );
        abort_unless(
            in_array($payment->statut, ['valide', 'annule'], true),
            404
        );

        $payment->load([
            'participation.client',
            'participation.dossier',
            'auteur',
        ]);

        $participation = $payment->participation;

        // Total payé (validés uniquement) pour cette participation
        $totalPaye = $participation->payments()
            ->where('statut', 'valide')
            ->sum('montant');

        $montantDu   = (float) $participation->montant_du;
        $totalPaye   = (float) $totalPaye;
        $soldeRestant = max(0, $montantDu - $totalPaye);

        $data = [
            'payment'       => $payment,
            'participation' => $participation,
            'client'        => $participation->client,
            'dossier'       => $participation->dossier,
            'montantDu'     => $montantDu,
            'totalPaye'     => $totalPaye,
            'soldeRestant'  => $soldeRestant,
            'montantLettres'=> $this->nombreEnLettres((float) $payment->montant),
        ];

        $pdf = Pdf::loadView('payments.receipt', $data)
            ->setPaper('A4', 'portrait');

        $filename = 'recu-' . $payment->reference . '.pdf';

        // ?inline=1 => afficher dans le navigateur, sinon télécharger
        if (request()->boolean('inline')) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    /**
     * Convertit un nombre en lettres (français) pour le reçu.
     */
    private function nombreEnLettres(float $nombre): string
    {
        $entier = (int) floor($nombre);
        $centimes = (int) round(($nombre - $entier) * 100);

        $lettres = $this->entierEnLettres($entier);

        if ($centimes > 0) {
            $lettres .= ' dirhams et ' . $this->entierEnLettres($centimes) . ' centimes';
        } else {
            $lettres .= ' dirhams';
        }

        return ucfirst($lettres);
    }

    private function entierEnLettres(int $n): string
    {
        if ($n === 0) return 'zéro';

        $unites = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf',
                   'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize',
                   'dix-sept', 'dix-huit', 'dix-neuf'];

        $dizaines = ['', '', 'vingt', 'trente', 'quarante', 'cinquante',
                     'soixante', 'soixante', 'quatre-vingt', 'quatre-vingt'];

        if ($n < 20) return $unites[$n];

        if ($n < 100) {
            $d = intdiv($n, 10);
            $u = $n % 10;
            if ($d === 7 || $d === 9) {
                // soixante-dix / quatre-vingt-dix
                $base = $dizaines[$d];
                $rest = $unites[10 + $u];
                return $base . '-' . $rest;
            }
            if ($u === 0) return $dizaines[$d] . ($d === 8 ? 's' : '');
            if ($u === 1 && $d !== 8) return $dizaines[$d] . ' et un';
            return $dizaines[$d] . '-' . $unites[$u];
        }

        if ($n < 1000) {
            $c = intdiv($n, 100);
            $r = $n % 100;
            $prefix = ($c === 1) ? 'cent' : $unites[$c] . ' cent';
            if ($r === 0) return $prefix . ($c > 1 ? 's' : '');
            return $prefix . ' ' . $this->entierEnLettres($r);
        }

        if ($n < 1000000) {
            $m = intdiv($n, 1000);
            $r = $n % 1000;
            $prefix = ($m === 1) ? 'mille' : $this->entierEnLettres($m) . ' mille';
            if ($r === 0) return $prefix;
            return $prefix . ' ' . $this->entierEnLettres($r);
        }

        if ($n < 1000000000) {
            $m = intdiv($n, 1000000);
            $r = $n % 1000000;
            $prefix = ($m === 1) ? 'un million' : $this->entierEnLettres($m) . ' millions';
            if ($r === 0) return $prefix;
            return $prefix . ' ' . $this->entierEnLettres($r);
        }

        return (string) $n; // fallback
    }
}