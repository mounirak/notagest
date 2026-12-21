<?php

namespace App\Http\Controllers;

use App\Http\Requests\ParticipationRequest;
use App\Models\Client;
use App\Models\Dossier;
use App\Models\Participation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ParticipationController extends Controller
{
    public function store(ParticipationRequest $request, Dossier $dossier)
    {
        DB::transaction(function () use ($request, $dossier) {
            $dossier = Dossier::whereKey($dossier->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $dossier);
            if (! Client::whereKey($request->client_id)->where('is_active', true)->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['client_id' => __('dossiers_ui.exists')]);
            }

            $dossier->participations()->create($request->validated());
        });

        return back()->with('success', __('dossiers_ui.saved'));
    }

    public function update(ParticipationRequest $request, Dossier $dossier, Participation $participation)
    {
        abort_unless($participation->dossier_id === $dossier->id, 404);
        DB::transaction(function () use ($request, $dossier, $participation) {
            $dossier = Dossier::whereKey($dossier->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $dossier);
            $participation = $dossier->participations()->whereKey($participation->id)->lockForUpdate()->firstOrFail();
            if ($participation->client_id != $request->client_id) {
                if ($participation->documentRequests()->exists()) {
                    throw ValidationException::withMessages(['client_id' => __('document_requests.party_has_requests')]);
                }
                if (! Client::whereKey($request->client_id)->where('is_active', true)->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(['client_id' => __('dossiers_ui.exists')]);
                }
            }

            $participation->update($request->validated());
        });

        return back()->with('success', __('dossiers_ui.saved'));
    }

    public function destroy(Dossier $dossier, Participation $participation)
    {
        abort_unless($participation->dossier_id === $dossier->id, 404);
        DB::transaction(function () use ($dossier, $participation) {
            $dossier = Dossier::whereKey($dossier->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $dossier);
            $participation = $dossier->participations()->whereKey($participation->id)->lockForUpdate()->firstOrFail();
            if ($dossier->participations()->count() <= 1) {
                throw ValidationException::withMessages(['participation' => __('dossiers_ui.one_party')]);
            }
            if ($participation->documentRequests()->exists()) {
                throw ValidationException::withMessages(['participation' => __('document_requests.party_has_requests')]);
            }

            $participation->delete();
        });

        return back()->with('success', __('dossiers_ui.deleted'));
    }
}
