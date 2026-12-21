@extends('layouts.main')

@section('title', __('messages.absences'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">{{ __('messages.absences_conges') }}</h1>
        <a href="{{ route('absences.create') }}" class="btn btn-rouge">{{ __('messages.ajouter_absence') }}</a>
    </div>

    {{-- ===== absences accordées du mois ===== --}}
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>{{ __('messages.absences_accordees_mois') }}</span>
            <form method="GET" action="{{ route('absences.index') }}" class="d-flex gap-2">
                <input type="hidden" name="decision" value="{{ $decision }}">
                <input type="month" name="mois" value="{{ $mois }}" class="form-control form-control-sm">
                <button class="btn btn-sm btn-outline-secondary">{{ __('messages.afficher') }}</button>
            </form>
        </div>
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>{{ __('messages.employe') }}</th>
                    <th>{{ __('messages.type_absence') }}</th>
                    <th>{{ __('messages.du') }}</th>
                    <th>{{ __('messages.au') }}</th>
                    <th>{{ __('messages.jours') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($absencesDuMois as $absence)
                    <tr>
                        <td>{{ $absence->employe->nomComplet() }}</td>
                        <td>{{ __('messages.absence_type_' . $absence->type) }}</td>
                        <td>{{ $absence->date_debut->format('d/m/Y') }}</td>
                        <td>{{ $absence->date_fin->format('d/m/Y') }}</td>
                        <td>{{ (int) $absence->nombreJours() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">{{ __('messages.aucune_absence_mois') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ===== toutes les demandes ===== --}}
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h5 mb-0">{{ __('messages.toutes_demandes') }}</h2>
        <div class="btn-group btn-group-sm">
            <a href="{{ route('absences.index', ['mois' => $mois]) }}" class="btn {{ $decision ? 'btn-outline-secondary' : 'btn-secondary' }}">{{ __('messages.tous') }}</a>
            @foreach (['en_attente', 'accorde', 'refuse'] as $choix)
                <a href="{{ route('absences.index', ['decision' => $choix, 'mois' => $mois]) }}"
                   class="btn {{ $decision == $choix ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ __('messages.decision_' . $choix) }}</a>
            @endforeach
        </div>
    </div>

    <div class="card">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>{{ __('messages.employe') }}</th>
                    <th>{{ __('messages.type_absence') }}</th>
                    <th>{{ __('messages.du') }}</th>
                    <th>{{ __('messages.au') }}</th>
                    <th>{{ __('messages.jours') }}</th>
                    <th>{{ __('messages.motif') }}</th>
                    <th>{{ __('messages.decision_absence') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($absences as $absence)
                    <tr>
                        <td>{{ $absence->employe->nomComplet() }}</td>
                        <td>{{ __('messages.absence_type_' . $absence->type) }}</td>
                        <td>{{ $absence->date_debut->format('d/m/Y') }}</td>
                        <td>{{ $absence->date_fin->format('d/m/Y') }}</td>
                        <td>{{ (int) $absence->nombreJours() }}</td>
                        <td>{{ $absence->motif ?? '—' }}</td>
                        <td>
                            @if ($absence->decision == 'accorde')
                                <span class="badge bg-success">{{ __('messages.decision_accorde') }}</span>
                            @elseif ($absence->decision == 'refuse')
                                <span class="badge bg-danger">{{ __('messages.decision_refuse') }}</span>
                            @else
                                <span class="badge bg-warning text-dark">{{ __('messages.decision_en_attente') }}</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            {{-- on ne décide qu'une fois --}}
                            @if ($absence->decision == 'en_attente')
                                <form method="POST" action="{{ route('absences.accorder', $absence) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-success">{{ __('messages.accorder') }}</button>
                                </form>
                                <form method="POST" action="{{ route('absences.refuser', $absence) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-danger">{{ __('messages.refuser') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted">{{ __('messages.aucune_absence') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
