@extends('layouts.main')

@section('title', __('messages.personnel'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">{{ __('messages.personnel') }}</h1>
        <a href="{{ route('employes.create') }}" class="btn btn-rouge">{{ __('messages.ajouter_employe') }}</a>
    </div>

    {{-- filtre par statut --}}
    <div class="btn-group btn-group-sm mb-3">
        <a href="{{ route('employes.index') }}" class="btn {{ $statut ? 'btn-outline-secondary' : 'btn-secondary' }}">{{ __('messages.tous') }}</a>
        <a href="{{ route('employes.index', ['statut' => 'actif']) }}" class="btn {{ $statut == 'actif' ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ __('messages.statut_actif') }}</a>
        <a href="{{ route('employes.index', ['statut' => 'sorti']) }}" class="btn {{ $statut == 'sorti' ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ __('messages.statut_sorti') }}</a>
    </div>

    <div class="card">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>{{ __('messages.matricule') }}</th>
                    <th>{{ __('messages.nom_complet') }}</th>
                    <th>{{ __('messages.poste') }}</th>
                    <th>{{ __('messages.type_contrat') }}</th>
                    <th>{{ __('messages.date_entree') }}</th>
                    <th>{{ __('messages.statut') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($employes as $employe)
                    <tr>
                        <td>{{ $employe->matricule }}</td>
                        <td>{{ $employe->nomComplet() }}</td>
                        <td>{{ $employe->poste }}</td>
                        <td>{{ __('messages.contrat_' . $employe->type_contrat) }}</td>
                        <td>{{ $employe->date_entree->format('d/m/Y') }}</td>
                        <td>
                            @if ($employe->statut == 'actif')
                                <span class="badge bg-success">{{ __('messages.statut_actif') }}</span>
                            @else
                                <span class="badge bg-secondary">{{ __('messages.statut_sorti') }}</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('employes.show', $employe) }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.voir') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">{{ __('messages.aucun_employe') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
