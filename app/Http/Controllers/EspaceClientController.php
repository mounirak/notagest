<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\DocumentRequest;
use App\Models\DocumentVersion;
use App\Models\Dossier;
use App\Models\Participation;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EspaceClientController extends Controller
{
    public function index(Request $request): View
    {
        $client = $this->activeClient($request);

        $dossiersCollection = $client->dossiers()
            ->select([
                'dossiers.id', 'dossiers.reference', 'dossiers.type',
                'dossiers.objet', 'dossiers.statut', 'dossiers.ouvert_le',
            ])
            ->orderBy('dossiers.id')
            ->get();

        $participationIds = $dossiersCollection->pluck('pivot.id')->filter()->values();

        $paiementsParParticipation = Participation::whereIn('id', $participationIds)
            ->withSum([
                'payments as total_paye' => fn ($q) => $q->where('statut', 'valide'),
            ], 'montant')
            ->pluck('total_paye', 'id');

        $demandesParParticipation = DocumentRequest::with([
            'versions' => fn ($q) => $q->orderByDesc('number'),
        ])
            ->whereIn('participation_id', $participationIds)
            ->get()
            ->groupBy('participation_id');

        $demandesPiecesCount = 0;

        $dossiers = $dossiersCollection->map(function (Dossier $dossier) use (
            $paiementsParParticipation, $demandesParParticipation, &$demandesPiecesCount
        ) {
            $participationId = $dossier->pivot->id;
            $totalDu = (float) ($dossier->pivot->montant_du ?? 0);
            $totalPaye = (float) ($paiementsParParticipation[$participationId] ?? 0);
            $solde = max(0, $totalDu - $totalPaye);

            $reqs = $demandesParParticipation[$participationId] ?? collect();
            $rejected = $reqs->filter(fn ($r) => $this->effectiveRequestStatus($r) === DocumentRequest::REJECTED);
            $pending  = $reqs->filter(fn ($r) => $this->effectiveRequestStatus($r) === DocumentRequest::PENDING);
            $submitted = $reqs->filter(fn ($r) => $this->effectiveRequestStatus($r) === DocumentRequest::SUBMITTED);

            $actionableCount = $rejected->count() + $pending->count();
            $demandesPiecesCount += $actionableCount;

            if ($rejected->isNotEmpty()) {
                $nextAction = __('client_portal.action_fix', ['title' => $rejected->first()->title]);
            } elseif ($pending->isNotEmpty()) {
                $nextAction = __('client_portal.action_upload', ['title' => $pending->first()->title]);
            } elseif ($submitted->isNotEmpty()) {
                $nextAction = __('client_portal.action_wait_verify');
            } elseif ($dossier->statut === 'signe') {
                $nextAction = __('client_portal.action_view_act');
            } elseif ($dossier->statut === 'archive') {
                $nextAction = __('client_portal.action_none');
            } else {
                $nextAction = __('client_portal.action_wait_office');
            }

            return $this->dossierData($dossier, [
                'montant_du' => $totalDu,
                'total_paye' => $totalPaye,
                'solde' => $solde,
                'next_action' => $nextAction,
                'has_pending' => $actionableCount > 0,
            ]);
        });

        $totalDuGlobal = (float) $dossiers->sum(fn ($d) => $d['montant_du']);
        $totalPayeGlobal = (float) $dossiers->sum(fn ($d) => $d['total_paye']);
        $soldeGlobal = max(0, $totalDuGlobal - $totalPayeGlobal);

        $recus = Payment::with(['participation.dossier'])
            ->whereIn('participation_id', $participationIds)
            ->where('statut', 'valide')
            ->latest('date_paiement')
            ->take(5)
            ->get();

        $documentsPublies = $dossiersCollection
            ->filter(fn (Dossier $d) => in_array($d->statut, ['signe', 'archive'], true))
            ->map(fn (Dossier $d) => [
                'reference' => $d->reference,
                'type' => $d->type,
                'objet' => $d->objet,
            ])
            ->values();

        return view('espace-client.index', compact(
            'client', 'dossiers', 'demandesPiecesCount',
            'totalDuGlobal', 'totalPayeGlobal', 'soldeGlobal',
            'recus', 'documentsPublies'
        ));
    }

    public function show(Request $request, string $dossier): View
    {
        $client = $this->activeClient($request);

        $case = $client->dossiers()
            ->select([
                'dossiers.id', 'dossiers.reference', 'dossiers.type',
                'dossiers.objet', 'dossiers.statut', 'dossiers.ouvert_le',
            ])
            ->whereKey($dossier)
            ->firstOrFail();

        $participationId = $case->pivot->id;

        $documentRequests = DocumentRequest::with([
            'versions' => fn ($q) => $q->orderByDesc('number'),
        ])
            ->where('participation_id', $participationId)
            ->orderBy('id')
            ->get();

        $requests = $documentRequests->map(function (DocumentRequest $req) {
            return [
                'id' => $req->id,
                'title' => $req->title,
                'status' => $this->effectiveRequestStatus($req),
                'latest' => $req->versions->first(),
                'created_at' => $req->created_at,
            ];
        });

        $totalDu = (float) ($case->pivot->montant_du ?? 0);
        $totalPaye = (float) Payment::where('participation_id', $participationId)
            ->where('statut', 'valide')->sum('montant');
        $solde = max(0, $totalDu - $totalPaye);

        $hasRejected = $requests->filter(fn ($r) => $r['status'] === DocumentRequest::REJECTED)->count();
        $hasPending  = $requests->filter(fn ($r) => $r['status'] === DocumentRequest::PENDING)->count();
        $hasSubmitted = $requests->filter(fn ($r) => $r['status'] === DocumentRequest::SUBMITTED)->count();

        if ($requests->isEmpty()) {
            $collecteState = $case->statut === 'ouvert' ? 'current' : 'done';
            $collecteSub = $case->statut === 'ouvert' ? 'En cours' : 'Terminée';
        } else {
            $collecteState = ($hasRejected + $hasPending + $hasSubmitted) > 0 ? 'current' : 'done';
            $parts = [];
            if ($hasRejected > 0) $parts[] = $hasRejected . ' pièce(s) à corriger';
            if ($hasPending > 0) $parts[] = $hasPending . ' pièce(s) à déposer';
            if ($hasSubmitted > 0) $parts[] = $hasSubmitted . ' en vérification';
            $collecteSub = $collecteState === 'current' ? 'En cours · ' . implode(', ', $parts) : 'Terminée';
        }

        $parts = [];
        if ($hasRejected > 0) $parts[] = __('client_portal.pieces_to_fix', ['count' => $hasRejected]);
        if ($hasPending > 0)  $parts[] = __('client_portal.pieces_to_upload', ['count' => $hasPending]);
        if ($hasSubmitted > 0) $parts[] = __('client_portal.pieces_in_verify', ['count' => $hasSubmitted]);

        if ($requests->isEmpty()) {
            $collecteState = $case->statut === 'ouvert' ? 'current' : 'done';
            $collecteSub = $case->statut === 'ouvert'
                ? __('client_portal.step_collect_progress', ['details' => '—'])
                : __('client_portal.step_collect_done');
        } else {
            $collecteState = ($hasRejected + $hasPending + $hasSubmitted) > 0 ? 'current' : 'done';
            $collecteSub = $collecteState === 'current'
                ? __('client_portal.step_collect_progress', ['details' => implode(', ', $parts)])
                : __('client_portal.step_collect_done');
        }

        $steps = [
            ['label' => __('client_portal.step_opening'), 'sub' => $case->ouvert_le?->format('d/m/Y'), 'state' => 'done'],
            ['label' => __('client_portal.step_collect'), 'sub' => $collecteSub, 'state' => $collecteState],
            ['label' => __('client_portal.step_prepare'), 'sub' => '', 'state' => in_array($case->statut, ['signe', 'archive'], true) ? 'done' : 'todo'],
            ['label' => __('client_portal.step_sign'), 'sub' => __('client_portal.step_sign_sub'), 'state' => in_array($case->statut, ['signe', 'archive'], true) ? 'done' : 'todo'],
            ['label' => __('client_portal.step_deliver'), 'sub' => '', 'state' => $case->statut === 'archive' ? 'done' : 'todo'],
        ];

        $dossierData = $this->dossierData($case, [
            'montant_du' => $totalDu,
            'total_paye' => $totalPaye,
            'solde' => $solde,
        ]);

        return view('espace-client.show', [
            'client' => $client,
            'dossier' => $dossierData,
            'requests' => $requests,
            'steps' => $steps,
            'totalDu' => $totalDu,
            'totalPaye' => $totalPaye,
            'solde' => $solde,
        ]);
    }

    public function upload(Request $request, DocumentRequest $documentRequest): RedirectResponse
    {
        $client = $this->activeClient($request);

        $owns = Participation::where('client_id', $client->id)
            ->where('id', $documentRequest->participation_id)
            ->exists();
        abort_unless($owns, 403, 'Accès refusé.');

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $file = $request->file('file');
        $nextNumber = ((int) $documentRequest->versions()->max('number')) + 1;
        $path = $file->storeAs(
            'private/documents/' . $documentRequest->id,
            Str::uuid() . '.' . $file->getClientOriginalExtension(),
            'local'
        );

        DocumentVersion::create([
            'document_request_id' => $documentRequest->id,
            'number' => $nextNumber,
            'uploaded_by' => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'status' => 'submitted',
        ]);

        $documentRequest->update(['status' => DocumentRequest::SUBMITTED]);

        return back()->with('success', 'Pièce déposée avec succès.');
    }

    private function activeClient(Request $request): Client
    {
        abort_unless($request->user()->is_active, 403);
        $client = Client::where('user_id', auth()->id())->where('is_active', true)->first();
        abort_unless($client, 403);
        return $client;
    }

    private function dossierData(Dossier $dossier, array $extra = []): array
    {
        return array_merge([
            'id' => $dossier->id,
            'reference' => $dossier->reference,
            'type' => $dossier->type,
            'objet' => $dossier->objet,
            'statut' => $dossier->statut,
            'ouvert_le' => $dossier->ouvert_le->format('Y-m-d'),
            'qualite' => $dossier->pivot->qualite,
        ], $extra);
    }

    private function effectiveRequestStatus(DocumentRequest $request): string
    {
        if ($request->status === DocumentRequest::REJECTED) return DocumentRequest::REJECTED;
        if ($request->status === DocumentRequest::ACCEPTED) return DocumentRequest::ACCEPTED;

        $latest = $request->versions->sortByDesc('number')->first();
        if ($latest && $latest->status) return $latest->status;

        return $request->status ?: DocumentRequest::PENDING;
    }
}