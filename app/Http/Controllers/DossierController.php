<?php

namespace App\Http\Controllers;

use App\Http\Requests\DossierRequest;
use App\Models\Client;
use App\Models\Dossier;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DossierController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Dossier::class);
        $q = $request->string('q')->toString();
        $dossiers = Dossier::with('notaire')->withCount('participations')->when($q, fn ($query) => $query->where(fn ($query) => $query->where('reference', 'like', "%$q%")->orWhere('objet', 'like', "%$q%")))->when($request->filled('type'), fn ($query) => $query->where('type', $request->type))->when($request->filled('statut'), fn ($query) => $query->where('statut', $request->statut))->when($request->filled('notaire_id'), fn ($query) => $query->where('notaire_id', $request->notaire_id))->latest()->paginate(25)->withQueryString();

        return view('dossiers.index', ['dossiers' => $dossiers, 'notaires' => $this->notaires()]);
    }

    public function create()
    {
        Gate::authorize('create', Dossier::class);

        return view('dossiers.form', ['dossier' => new Dossier, 'clients' => Client::where('is_active', true)->orderBy('id')->get(), 'notaires' => $this->notaires()]);
    }

    public function store(DossierRequest $request)
    {
        $data = $request->validated();
        $dossier = DB::transaction(function () use ($data) {
            $notaire = User::whereKey($data['notaire_id'])->lockForUpdate()->first();
            if (! $notaire || ! $notaire->is_active || ! $notaire->hasRole('notaire')) {
                throw ValidationException::withMessages(['notaire_id' => __('dossiers_ui.exists')]);
            }

            $clientIds = collect($data['participations'])->pluck('client_id')->sort()->values();
            $activeCount = Client::whereIn('id', $clientIds)->where('is_active', true)->lockForUpdate()->get()->count();
            if ($activeCount !== $clientIds->count()) {
                throw ValidationException::withMessages(['participations' => __('dossiers_ui.exists')]);
            }

            $dossier = Dossier::create(['reference' => 'DOS-'.now()->format('Y').'-'.strtoupper((string) Str::uuid()), 'type' => $data['type'], 'objet' => $data['objet'], 'ouvert_le' => $data['ouvert_le'], 'notaire_id' => $data['notaire_id'], 'statut' => 'ouvert']);
            foreach ($data['participations'] as $item) {
                $dossier->participations()->create($item);
            }

            return $dossier;
        });

        return redirect()->route('dossiers.show', $dossier)->with('success', __('dossiers_ui.saved'));
    }

    public function show(Dossier $dossier)
    {
        Gate::authorize('view', $dossier);
        $dossier->load('notaire', 'participations.client');

        return view('dossiers.show', ['dossier' => $dossier, 'clients' => Client::where('is_active', true)->orderBy('id')->get()]);
    }

    public function edit(Dossier $dossier)
    {
        Gate::authorize('update', $dossier);

        return view('dossiers.form', ['dossier' => $dossier, 'clients' => Client::where('is_active', true)->get(), 'notaires' => $this->notaires()]);
    }

    public function update(DossierRequest $request, Dossier $dossier)
    {
        $data = $request->validated();
        DB::transaction(function () use ($data, $dossier) {
            $dossier = Dossier::whereKey($dossier->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $dossier);
            $notaire = User::whereKey($data['notaire_id'])->lockForUpdate()->first();
            if (! $notaire || ! $notaire->is_active || ! $notaire->hasRole('notaire')) {
                throw ValidationException::withMessages(['notaire_id' => __('dossiers_ui.exists')]);
            }

            if (isset($data['statut']) && $data['statut'] !== $dossier->statut && ! ($dossier->statut === 'ouvert' && $data['statut'] === 'en_cours')) {
                throw ValidationException::withMessages(['statut' => __('dossiers_ui.status_unavailable')]);
            }

            $dossier->update(collect($data)->except('participations')->all());
        });

        return redirect()->route('dossiers.show', $dossier)->with('success', __('dossiers_ui.saved'));
    }

    public function destroy(Dossier $dossier)
    {
        Gate::authorize('delete', $dossier);
        DB::transaction(function () use ($dossier) {
            $dossier = Dossier::whereKey($dossier->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('delete', $dossier);
            if ($dossier->actes()->exists()) {
                throw ValidationException::withMessages(['dossier' => __('actes.case_has_deeds')]);
            }
            if ($dossier->participations()->whereHas('documentRequests')->exists()) {
                throw ValidationException::withMessages([
                    'dossier' => __('document_requests.dossier_has_requests'),
                ]);
            }
            $dossier->participations()->delete();
            $dossier->delete();
        });

        return redirect()->route('dossiers.index')->with('success', __('dossiers_ui.deleted'));
    }

    private function notaires()
    {
        return User::whereHas('roles', fn ($query) => $query->where('name', 'notaire')->where('guard_name', 'web'))->where('is_active', true)->orderBy('name')->get();
    }
}
