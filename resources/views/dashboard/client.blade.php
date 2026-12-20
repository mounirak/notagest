@extends('layouts.main')

@section('title', __('messages.mes_dossiers'))

@section('content')
    <h1 class="h3 mb-4">{{ __('messages.bonjour') }} {{ auth()->user()->name }}</h1>

    <h2 class="h6 text-muted text-uppercase mb-3">{{ __('messages.mes_dossiers') }}</h2>

    {{-- la liste des dossiers du client sera ajoutée par Mounir --}}
    <div class="carte-tache text-muted">{{ __('messages.bientot') }}</div>
@endsection
