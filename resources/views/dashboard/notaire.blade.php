@extends('layouts.main')

@section('title', __('messages.tableau_de_bord'))

@section('content')
    <h1 class="h3 mb-4">{{ __('messages.bonjour') }} {{ auth()->user()->name }}</h1>

    <h2 class="h6 text-muted text-uppercase mb-3">{{ __('messages.a_traiter') }}</h2>

    {{-- les chiffres seront calculés plus tard (tableau de bord : Doha) --}}
    <div class="row g-3">
        <div class="col-md-3">
            <div class="carte-tache">
                <div class="text-muted">{{ __('messages.actes_a_valider') }}</div>
                <div class="nombre">0</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="carte-tache">
                <div class="text-muted">{{ __('messages.pieces_a_verifier') }}</div>
                <div class="nombre">0</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="carte-tache">
                <div class="text-muted">{{ __('messages.incidents_ouverts') }}</div>
                <div class="nombre">0</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="carte-tache">
                <div class="text-muted">{{ __('messages.paie_a_regler') }}</div>
                <div class="nombre">0 DH</div>
            </div>
        </div>
    </div>
@endsection
