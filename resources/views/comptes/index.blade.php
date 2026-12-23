@extends('layouts.main')

@section('title', __('messages.comptes'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">{{ __('messages.comptes') }}</h1>
        <a href="{{ route('comptes.create') }}" class="btn btn-rouge">{{ __('messages.creer_compte') }}</a>
    </div>

    <div class="card">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>{{ __('messages.nom') }}</th>
                    <th>{{ __('messages.email') }}</th>
                    <th>{{ __('messages.role') }}</th>
                    <th>{{ __('messages.langue') }}</th>
                    <th>{{ __('messages.statut') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($comptes as $compte)
                    <tr>
                        <td>{{ $compte->name }}</td>
                        <td>{{ $compte->email }}</td>
                        <td>{{ __('messages.' . $compte->getRoleNames()->first()) }}</td>
                        <td>{{ strtoupper($compte->locale) }}</td>
                        <td>
                            @if ($compte->is_active)
                                <span class="badge bg-success">{{ __('messages.compte_actif') }}</span>
                            @else
                                <span class="badge bg-secondary">{{ __('messages.compte_inactif') }}</span>
                            @endif
                        </td>
                        <td class="text-end">
                            {{-- pas de bouton sur son propre compte --}}
                            @if ($compte->id != auth()->id())
                                <form method="POST" action="{{ route('comptes.etat', $compte) }}">
                                    @csrf
                                    @method('PATCH')
                                    @if ($compte->is_active)
                                        <button class="btn btn-sm btn-outline-danger">{{ __('messages.desactiver') }}</button>
                                    @else
                                        <button class="btn btn-sm btn-outline-success">{{ __('messages.activer') }}</button>
                                    @endif
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
