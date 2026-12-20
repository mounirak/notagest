<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Dossier;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EspaceClientController extends Controller
{
    public function index(Request $request): View
    {
        $client = $this->activeClient($request);
        $dossiers = $client->dossiers()->select(['dossiers.id', 'dossiers.reference', 'dossiers.type', 'dossiers.objet', 'dossiers.statut', 'dossiers.ouvert_le'])->orderBy('dossiers.id')->get();

        $dossiers = $dossiers->map(fn (Dossier $dossier) => $this->dossierData($dossier));

        return view('espace-client.index', compact('client', 'dossiers'));
    }

    public function show(Request $request, string $dossier): View
    {
        $client = $this->activeClient($request);
        $case = $client->dossiers()->select(['dossiers.id', 'dossiers.reference', 'dossiers.type', 'dossiers.objet', 'dossiers.statut', 'dossiers.ouvert_le'])->whereKey($dossier)->firstOrFail();

        $dossier = $this->dossierData($case);

        return view('espace-client.show', compact('client', 'dossier'));
    }

    private function activeClient(Request $request): Client
    {
        abort_unless($request->user()->is_active, 403);
        $client = Client::where('user_id', auth()->id())->where('is_active', true)->first();
        abort_unless($client, 403);

        return $client;
    }

    private function dossierData(Dossier $dossier): array
    {
        return [
            'id' => $dossier->id,
            'reference' => $dossier->reference,
            'type' => $dossier->type,
            'objet' => $dossier->objet,
            'statut' => $dossier->statut,
            'ouvert_le' => $dossier->ouvert_le->format('Y-m-d'),
            'qualite' => $dossier->pivot->qualite,
        ];
    }
}
