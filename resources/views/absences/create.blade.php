@extends('layouts.main')

@section('title', __('messages.ajouter_absence'))

@section('content')
    <h1 class="h4 mb-3">{{ __('messages.ajouter_absence') }}</h1>

    <form method="POST" action="{{ route('absences.store') }}" class="card card-body">
        @csrf

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">{{ __('messages.employe') }} *</label>
                <select name="employe_id" class="form-select" required>
                    <option value="">—</option>
                    @foreach ($employes as $employe)
                        <option value="{{ $employe->id }}" @selected(old('employe_id') == $employe->id)>{{ $employe->matricule }} — {{ $employe->nomComplet() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('messages.type_absence') }} *</label>
                <select name="type" class="form-select" required>
                    @foreach (['conge', 'maladie', 'absence'] as $type)
                        <option value="{{ $type }}" @selected(old('type') == $type)>{{ __('messages.absence_type_' . $type) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">{{ __('messages.du') }} *</label>
                <input type="date" name="date_debut" class="form-control" value="{{ old('date_debut') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('messages.au') }} *</label>
                <input type="date" name="date_fin" class="form-control" value="{{ old('date_fin') }}" required>
            </div>

            <div class="col-12">
                <label class="form-label">{{ __('messages.motif') }}</label>
                <input type="text" name="motif" class="form-control" value="{{ old('motif') }}">
            </div>
        </div>

        <div class="mt-4">
            <button class="btn btn-rouge">{{ __('messages.enregistrer') }}</button>
            <a href="{{ route('absences.index') }}" class="btn btn-outline-secondary">{{ __('messages.annuler') }}</a>
        </div>
    </form>
@endsection
