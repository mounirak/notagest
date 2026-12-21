<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Participation;
use Illuminate\Http\Request;

class ClientPaymentController extends Controller
{
    /**
     * Liste des reçus + soldes du client connecté.
     */
    public function index()
    {
        $user = auth()->user();

        // Le client est lié à un User via client.user_id
        $client = $user->client;

        abort_unless($client, 403, 'Aucun profil client associé.');

        // Participations du client avec total payé
        $participations = Participation::with(['dossier'])
            ->withSum([
                'payments as total_paye' => function ($query) {
                    $query->where('statut', 'valide');
                }
            ], 'montant')
            ->where('client_id', $client->id)
            ->orderByDesc('id')
            ->get();

        // Totaux globaux
        $totalDu = (float) $participations->sum('montant_du');
        $totalPaye = (float) $participations->sum(fn ($p) => (float) ($p->total_paye ?? 0));
        $solde = max(0, $totalDu - $totalPaye);

        // Reçus valides du client (via participations)
        $paymentIds = $participations->pluck('id');

        $payments = Payment::with(['participation.dossier'])
            ->whereIn('participation_id', $paymentIds)
            ->where('statut', 'valide')
            ->latest('date_paiement')
            ->paginate(10);

        return view('clients.payments.index', compact(
            'client',
            'participations',
            'payments',
            'totalDu',
            'totalPaye',
            'solde'
        ));
    }

    /**
     * Télécharger / afficher un reçu (vérification d'appartenance).
     */
    public function receipt(Payment $payment)
    {
        $user = auth()->user();
        $client = $user->client;

        abort_unless($client, 403);

        // Vérifier que le paiement appartient bien à une participation du client
        $owns = Participation::where('client_id', $client->id)
            ->where('id', $payment->participation_id)
            ->exists();

        abort_unless($owns, 403, 'Accès refusé à ce reçu.');

        // Réutilise la méthode receipt() du PaymentController
        return app(PaymentController::class)->receipt($payment);
    }
}