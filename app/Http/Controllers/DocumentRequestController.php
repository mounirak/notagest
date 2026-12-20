<?php

namespace App\Http\Controllers;

use App\Models\DocumentRequest;
use App\Models\Dossier;
use App\Models\Participation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentRequestController extends Controller
{
    public function index()
    {
        $requests = DocumentRequest::query()
            ->join('participations', 'participations.id', '=', 'document_requests.participation_id')
            ->join('dossiers', 'dossiers.id', '=', 'participations.dossier_id')
            ->with('participation.client')
            ->select('document_requests.*', 'dossiers.reference')
            ->latest('document_requests.id')
            ->paginate(15);

        return view('document-requests.index', compact('requests'));
    }

    public function create(Request $request)
    {
        $selected = $request->validate(['dossier_id' => ['nullable', 'integer', 'exists:dossiers,id']]);
        $dossierId = $selected['dossier_id'] ?? null;
        $dossiers = DB::table('dossiers')->orderBy('reference')->get(['id', 'reference']);
        $parties = $dossierId === null
            ? collect()
            : $this->parties($dossierId)->with('client')->get()
                ->sortBy(fn (Participation $party) => $party->client->display_name);

        return view('document-requests.create', compact('dossiers', 'dossierId', 'parties'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'dossier_id' => ['required', 'integer'],
            'participation_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:120'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'due_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ], [], __('document_requests.fields'));

        DB::transaction(function () use ($data, $request) {
            $dossier = Dossier::query()->lockForUpdate()->find($data['dossier_id']);
            if ($dossier === null) {
                throw ValidationException::withMessages(['dossier_id' => __('dossiers_ui.exists')]);
            }

            $party = $this->parties($data['dossier_id'])
                ->where('participations.id', $data['participation_id'])
                ->lockForUpdate()->first(['participations.id']);

            if ($party === null) {
                throw ValidationException::withMessages(['participation_id' => __('document_requests.invalid_party')]);
            }

            DocumentRequest::create([
                'participation_id' => $party->id,
                'requested_by' => $request->user()->id,
                'title' => $data['title'],
                'instructions' => $data['instructions'] ?? null,
                'due_on' => $data['due_on'] ?? null,
            ]);
        });

        return redirect()->route('document-requests.index')->with('status', __('document_requests.saved'));
    }

    private function parties(int $dossierId): Builder
    {
        return Participation::query()->where('dossier_id', $dossierId)
            ->whereHas('client', fn (Builder $client) => $client->where('is_active', true));
    }
}
