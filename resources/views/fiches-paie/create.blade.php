@extends('layouts.main')

@section('title', __('messages.creer_fiche'))

@section('content')
    <h1 class="h4 mb-3">{{ __('messages.creer_fiche') }}</h1>

    <form method="POST" action="{{ route('fiches-paie.store') }}" class="card card-body" style="max-width: 600px">
        @csrf

        <div class="mb-3">
            <label class="form-label">{{ __('messages.employe') }} *</label>
            <select name="employe_id" class="form-select" required>
                <option value="">—</option>
                @foreach ($employes as $employe)
                    <option value="{{ $employe->id }}" @selected(old('employe_id') == $employe->id)>{{ $employe->matricule }} — {{ $employe->nomComplet() }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">{{ __('messages.mois') }} *</label>
            <input type="month" name="mois" class="form-control" value="{{ old('mois', $mois) }}" required>
        </div>

        <p class="text-muted small">{{ __('messages.salaire_repris_historique') }}</p>

        <div>
            <button class="btn btn-rouge">{{ __('messages.enregistrer') }}</button>
            <a href="{{ route('fiches-paie.index') }}" class="btn btn-outline-secondary">{{ __('messages.annuler') }}</a>
        </div>
    </form>
@endsection
