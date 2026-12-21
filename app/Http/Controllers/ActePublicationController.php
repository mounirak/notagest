<?php

namespace App\Http\Controllers;

use App\Models\Acte;
use App\Models\Dossier;
use App\Models\User;
use App\Services\SaleDeedPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ActePublicationController extends Controller
{
    public function edit(Request $request, Acte $acte)
    {
        $this->authorizePublication($request->user(), $acte, $acte->dossier);
        $recipients = $this->eligibleRecipients($acte->dossier);
        $publications = $acte->publications()->get()->keyBy('user_id');
        $hasStoredRecipients = $publications->isNotEmpty();
        $selected = $recipients->filter(function ($participation, $accountId) use ($publications) {
            $publication = $publications->get($accountId);

            return $publication?->participation_id === $participation->id
                && $publication->client_id === $participation->client_id;
        })->keys()->all();

        return view('actes.publication', compact('acte', 'recipients', 'selected', 'hasStoredRecipients'));
    }

    public function update(Request $request, Acte $acte)
    {
        $this->authorizePublication($request->user(), $acte, $acte->dossier);
        $validated = $request->validate([
            'recipients' => ['sometimes', 'array'],
            'recipients.*' => ['required', 'integer', 'distinct'],
        ]);
        $ids = $validated['recipients'] ?? [];

        DB::transaction(function () use ($acte, $request, $ids) {
            $dossier = Dossier::query()->lockForUpdate()->findOrFail($acte->dossier_id);
            $locked = $dossier->actes()->lockForUpdate()->findOrFail($acte->id);
            $this->authorizePublication($request->user(), $locked, $dossier);
            $eligible = $this->eligibleRecipients($dossier);

            $rows = [];
            foreach ($ids as $id) {
                $participation = $eligible->get($id);
                if ($participation === null) {
                    throw ValidationException::withMessages(['recipients' => __('acte_publications.invalid_recipient')]);
                }
                $rows[] = [
                    'acte_id' => $locked->id,
                    'participation_id' => $participation->id,
                    'client_id' => $participation->client_id,
                    'user_id' => $id,
                    'published_by' => $request->user()->id,
                ];
            }

            $locked->publications()->whereNotIn('user_id', $ids)->delete();
            if ($rows !== []) {
                $locked->publications()->upsert($rows, ['acte_id', 'user_id'], ['participation_id', 'client_id', 'published_by']);
            }
        });

        return redirect()->route('actes.publication.edit', $acte)->with('success', __('acte_publications.saved'));
    }

    public function pdf(Request $request, int $acte, string $locale, SaleDeedPdf $pdf): Response
    {
        $published = Acte::query()->publishedFor($request->user()->id)->findOrFail($acte);

        return $pdf->response($published, $locale);
    }

    private function authorizePublication(User $user, Acte $acte, Dossier $dossier): void
    {
        abort_unless($user->is_active && $user->hasRole('notaire') && $user->id === (int) $dossier->notaire_id, 403);
        abort_unless($acte->hasSignedPdf(), 409, __('acte_publications.signed_required'));
    }

    private function eligibleRecipients(Dossier $dossier): Collection
    {
        return $dossier->participations()->whereHas('client', function ($client) {
            $client->where('is_active', true)->whereHas('user', function ($user) {
                $user->where('is_active', true)->whereHas('roles', fn ($role) => $role
                    ->where('name', 'client')->where('guard_name', 'web'));
            });
        })->with('client.user')->orderBy('id')->get()->keyBy('client.user_id');
    }
}
