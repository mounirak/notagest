@extends('layouts.main')
@section('title', $asset->inventory_code)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ $asset->inventory_code }} — {{ $asset->designation }}</h1>
    <a href="{{ route('equipements.index') }}" class="btn btn-outline-secondary btn-sm">← Retour</a>
</div>

<div class="row g-3">
    <div class="col-md-5">
        <div class="card p-3">
            <h5 class="mb-2">Informations</h5>
            <p class="mb-1"><strong>Catégorie :</strong> {{ $asset->category }}</p>
            <p class="mb-1"><strong>Emplacement :</strong> {{ $asset->location ?? '—' }}</p>
            <p class="mb-1"><strong>Affectation :</strong> {{ $asset->assignment ?? '—' }}</p>
            <p class="mb-1"><strong>État :</strong> {{ $asset->state }}</p>
            <p class="mb-0"><strong>Coût :</strong> {{ $asset->cost ? number_format($asset->cost, 2, ',', ' ') . ' DH' : '—' }}</p>
        </div>

        @if($asset->isDisponible())
            <div class="card p-3 mt-3">
                <h5 class="mb-2">Déplacer / réaffecter</h5>
                <form method="POST" action="{{ route('assets.move', $asset) }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Nouvel emplacement</label>
                        <input name="new_location" class="form-control" value="{{ $asset->location }}">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Nouvelle affectation</label>
                        <select name="assigned_to_id" class="form-select">
                            <option value="">— Non affecté —</option>
                            @foreach(\App\Models\User::orderBy('name')->get() as $u)
                                <option value="{{ $u->id }}"
                                    @selected($asset->assigned_to_id == $u->id)>
                                    {{ $u->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Date</label>
                        <input type="date" name="moved_at" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <button class="btn btn-danger btn-sm">Enregistrer le déplacement</button>
                </form>
            </div>
        @else
            <div class="alert alert-warning mt-3">
                Bien indisponible — la réaffectation est bloquée.
            </div>
        @endif
    </div>

    <div class="col-md-7">
        <div class="card p-3 mb-3">
            <h5 class="mb-2">Historique des mouvements</h5>
            @forelse($asset->movements as $m)
                <div class="border-bottom py-2">
                    <strong>{{ $m->moved_at->format('d/m/Y') }}</strong> —
                    {{ $m->old_location ?? '—' }} → {{ $m->new_location ?? '—' }}
                    <br>
                    <small class="text-muted">
                        Affectation : {{ $m->old_assignment ?? '—' }} → {{ $m->new_assignment ?? '—' }}
                        · par {{ $m->author->name }}
                    </small>
                </div>
            @empty
                <p class="text-muted mb-0">Aucun mouvement enregistré.</p>
            @endforelse
        </div>

        <div class="card p-3">
            <h5 class="mb-2">Incidents liés</h5>
            @forelse($asset->incidents as $inc)
                <div class="border-bottom py-2">
                    <strong>{{ $inc->reference }}</strong> — {{ $inc->incident_date->format('d/m/Y') }}
                    <span class="badge {{ $inc->status === 'ouvert' ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }}">
                        {{ $inc->status }}
                    </span>
                    <div class="small">{{ $inc->description }}</div>
                </div>
            @empty
                <p class="text-muted mb-0">Aucun incident.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection