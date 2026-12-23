@extends('layouts.main')

@section('title', __('messages.fiche_paie'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">
            {{ __('messages.fiche_paie') }} — {{ $fiche->employe->nomComplet() }}
            <small class="text-muted">({{ $fiche->mois->format('m/Y') }})</small>
            @include('fiches-paie._statut')
        </h1>
        <a href="{{ route('fiches-paie.index', ['mois' => $fiche->mois->format('Y-m')]) }}" class="btn btn-outline-secondary">{{ __('messages.retour') }}</a>
    </div>

    <div class="row g-3">
        {{-- ===== calcul du net ===== --}}
        <div class="col-md-7">
            <div class="card">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('messages.motif') }}</th>
                            <th class="text-end">{{ __('messages.montant') }} (DH)</th>
                            @if ($fiche->estModifiable()) <th></th> @endif
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>{{ __('messages.salaire_base') }}</td>
                            <td class="text-end">{{ number_format($fiche->salaire_base, 2, ',', ' ') }}</td>
                            @if ($fiche->estModifiable()) <td></td> @endif
                        </tr>
                        @foreach ($fiche->lignes as $ligne)
                            <tr>
                                <td>
                                    {{ $ligne->type == 'prime' ? __('messages.prime') : __('messages.retenue') }} : {{ $ligne->motif }}
                                </td>
                                <td class="text-end {{ $ligne->type == 'prime' ? 'text-success' : 'text-danger' }}">
                                    {{ $ligne->type == 'prime' ? '+' : '−' }} {{ number_format($ligne->montant, 2, ',', ' ') }}
                                </td>
                                @if ($fiche->estModifiable())
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('fiches-paie.lignes.destroy', [$fiche, $ligne]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">×</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <th>{{ __('messages.net_a_payer') }}</th>
                            <th class="text-end fs-5">{{ number_format($fiche->net(), 2, ',', ' ') }} DH</th>
                            @if ($fiche->estModifiable()) <th></th> @endif
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- ===== actions selon le statut ===== --}}
        <div class="col-md-5">
            @if ($fiche->statut == 'brouillon')
                {{-- ajouter une prime / retenue --}}
                <div class="card card-body mb-3">
                    <h2 class="h6">{{ __('messages.ajouter_prime_retenue') }}</h2>
                    <form method="POST" action="{{ route('fiches-paie.lignes.store', $fiche) }}">
                        @csrf
                        <div class="mb-2">
                            <select name="type" class="form-select" required>
                                <option value="prime">{{ __('messages.prime') }}</option>
                                <option value="retenue">{{ __('messages.retenue') }}</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <input type="text" name="motif" class="form-control" placeholder="{{ __('messages.motif') }}" required>
                        </div>
                        <div class="mb-2">
                            <input type="number" step="0.01" min="0.01" name="montant" class="form-control" placeholder="{{ __('messages.montant') }}" required>
                        </div>
                        <button class="btn btn-outline-secondary w-100">{{ __('messages.ajouter') }}</button>
                    </form>
                </div>

                {{-- valider --}}
                <form method="POST" action="{{ route('fiches-paie.valider', $fiche) }}"
                      onsubmit="return confirm({{ Js::from(__('messages.confirmer_validation')) }})">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-rouge w-100">{{ __('messages.valider_fiche') }}</button>
                </form>
                <p class="text-muted small mt-2">{{ __('messages.validation_explication') }}</p>

            @elseif ($fiche->statut == 'validee')
                {{-- payer : date + référence --}}
                <div class="card card-body">
                    <h2 class="h6">{{ __('messages.enregistrer_reglement') }}</h2>
                    <form method="POST" action="{{ route('fiches-paie.payer', $fiche) }}">
                        @csrf
                        @method('PATCH')
                        <div class="mb-2">
                            <label class="form-label">{{ __('messages.date_reglement') }}</label>
                            <input type="date" name="date_reglement" class="form-control" value="{{ old('date_reglement', date('Y-m-d')) }}" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('messages.reference_reglement') }}</label>
                            <input type="text" name="reference_reglement" class="form-control" value="{{ old('reference_reglement') }}" placeholder="VIR-2026-11-004" required>
                        </div>
                        <button class="btn btn-success w-100">{{ __('messages.marquer_payee') }}</button>
                    </form>
                </div>

            @else
                {{-- payée --}}
                <div class="card card-body">
                    <dl class="row mb-0">
                        <dt class="col-6">{{ __('messages.date_reglement') }}</dt>
                        <dd class="col-6">{{ $fiche->date_reglement->format('d/m/Y') }}</dd>
                        <dt class="col-6">{{ __('messages.reference_reglement') }}</dt>
                        <dd class="col-6">{{ $fiche->reference_reglement }}</dd>
                    </dl>
                </div>
            @endif
        </div>
    </div>
@endsection
