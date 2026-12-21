@extends('layouts.main')

@section('title', $employe->nomComplet())

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">
            {{ $employe->nomComplet() }}
            <small class="text-muted">({{ $employe->matricule }})</small>
            @if ($employe->statut == 'actif')
                <span class="badge bg-success">{{ __('messages.statut_actif') }}</span>
            @else
                <span class="badge bg-secondary">{{ __('messages.statut_sorti') }}</span>
            @endif
        </h1>
        <div>
            <a href="{{ route('employes.edit', $employe) }}" class="btn btn-outline-secondary">{{ __('messages.modifier') }}</a>
            <a href="{{ route('employes.index') }}" class="btn btn-outline-secondary">{{ __('messages.retour') }}</a>
        </div>
    </div>

    <div class="row g-3">
        {{-- informations --}}
        <div class="col-md-6">
            <div class="card card-body h-100">
                <dl class="row mb-0">
                    <dt class="col-5">{{ __('messages.poste') }}</dt>
                    <dd class="col-7">{{ $employe->poste }}</dd>
                    <dt class="col-5">{{ __('messages.type_contrat') }}</dt>
                    <dd class="col-7">{{ __('messages.contrat_' . $employe->type_contrat) }}</dd>
                    <dt class="col-5">{{ __('messages.telephone') }}</dt>
                    <dd class="col-7">{{ $employe->telephone ?? '—' }}</dd>
                    <dt class="col-5">{{ __('messages.email') }}</dt>
                    <dd class="col-7">{{ $employe->email ?? '—' }}</dd>
                    <dt class="col-5">{{ __('messages.date_entree') }}</dt>
                    <dd class="col-7">{{ $employe->date_entree->format('d/m/Y') }}</dd>
                    <dt class="col-5">{{ __('messages.date_sortie') }}</dt>
                    <dd class="col-7">{{ $employe->date_sortie ? $employe->date_sortie->format('d/m/Y') : '—' }}</dd>
                    <dt class="col-5">{{ __('messages.compte_utilisateur') }}</dt>
                    <dd class="col-7">{{ $employe->user ? $employe->user->email : __('messages.aucun_compte') }}</dd>
                    <dt class="col-5">{{ __('messages.salaire_actuel') }}</dt>
                    <dd class="col-7">
                        @php $salaire = $employe->salaireA(); @endphp
                        {{ $salaire !== null ? number_format($salaire, 2, ',', ' ') . ' DH' : '—' }}
                    </dd>
                </dl>
            </div>
        </div>

        {{-- sortie de l'employé --}}
        <div class="col-md-6">
            <div class="card card-body h-100">
                <h2 class="h6">{{ __('messages.sortie_employe') }}</h2>
                @if ($employe->statut == 'actif')
                    <p class="text-muted small">{{ __('messages.sortie_explication') }}</p>
                    <form method="POST" action="{{ route('employes.sortie', $employe) }}" class="row g-2"
                          onsubmit="return confirm({{ Js::from(__('messages.confirmer_sortie')) }})">
                        @csrf
                        @method('PATCH')
                        <div class="col-7">
                            <input type="date" name="date_sortie" class="form-control" value="{{ old('date_sortie', date('Y-m-d')) }}" required>
                        </div>
                        <div class="col-5">
                            <button class="btn btn-outline-danger w-100">{{ __('messages.enregistrer_sortie') }}</button>
                        </div>
                    </form>
                @else
                    <p class="mb-0">{{ __('messages.employe_sorti_le') }} {{ $employe->date_sortie->format('d/m/Y') }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- historique des salaires --}}
    <div class="card mt-3">
        <div class="card-header">{{ __('messages.historique_salaires') }}</div>
        <div class="card-body">
            <form method="POST" action="{{ route('employes.salaires.store', $employe) }}" class="row g-2 mb-3">
                @csrf
                <div class="col-md-4">
                    <label class="form-label">{{ __('messages.salaire_base') }} (DH)</label>
                    <input type="number" step="0.01" min="0" name="salaire_base" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('messages.date_effet') }}</label>
                    <input type="date" name="date_effet" class="form-control" required>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button class="btn btn-rouge w-100">{{ __('messages.ajouter_salaire') }}</button>
                </div>
            </form>

            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>{{ __('messages.date_effet') }}</th>
                        <th>{{ __('messages.salaire_base') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employe->historiqueSalaires as $ligne)
                        <tr>
                            <td>{{ $ligne->date_effet->format('d/m/Y') }}</td>
                            <td>{{ number_format($ligne->salaire_base, 2, ',', ' ') }} DH</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="text-muted">{{ __('messages.aucun_salaire') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
