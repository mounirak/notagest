@extends('layouts.main')

@section('title', __('messages.ajouter_employe'))

@section('content')
    <h1 class="h4 mb-3">{{ __('messages.ajouter_employe') }}</h1>

    <form method="POST" action="{{ route('employes.store') }}" class="card card-body">
        @csrf

        @include('employes._form')

        {{-- salaire de départ : première ligne de l'historique --}}
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">{{ __('messages.salaire_base') }} (DH) *</label>
                <input type="number" step="0.01" min="0" name="salaire_base" class="form-control" value="{{ old('salaire_base') }}" required>
            </div>
        </div>

        <div class="mt-4">
            <button class="btn btn-rouge">{{ __('messages.enregistrer') }}</button>
            <a href="{{ route('employes.index') }}" class="btn btn-outline-secondary">{{ __('messages.annuler') }}</a>
        </div>
    </form>
@endsection
