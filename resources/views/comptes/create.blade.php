@extends('layouts.main')

@section('title', __('messages.creer_compte'))

@section('content')
    <h1 class="h4 mb-3">{{ __('messages.creer_compte') }}</h1>

    <form method="POST" action="{{ route('comptes.store') }}" class="card card-body" style="max-width: 600px">
        @csrf

        <div class="mb-3">
            <label class="form-label">{{ __('messages.nom') }} *</label>
            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label">{{ __('messages.email') }} *</label>
            <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label">{{ __('messages.role') }} *</label>
            <select name="role" class="form-select" required>
                @foreach (['secretaire', 'client', 'notaire'] as $role)
                    <option value="{{ $role }}" @selected(old('role') == $role)>{{ __('messages.' . $role) }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">{{ __('messages.langue') }} *</label>
            <select name="locale" class="form-select" required>
                <option value="fr">Français</option>
                <option value="en">English</option>
                <option value="ar">العربية</option>
            </select>
        </div>

        {{-- seulement pour un compte client --}}
        <div class="mb-3">
            <label class="form-label">{{ __('messages.fiche_client') }}</label>
            <select name="client_id" class="form-select">
                <option value="">—</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->display_name }}</option>
                @endforeach
            </select>
            <div class="form-text">{{ __('messages.fiche_client_aide') }}</div>
        </div>

        <p class="text-muted small">{{ __('messages.invitation_explication') }}</p>

        <div>
            <button class="btn btn-rouge">{{ __('messages.enregistrer') }}</button>
            <a href="{{ route('comptes.index') }}" class="btn btn-outline-secondary">{{ __('messages.annuler') }}</a>
        </div>
    </form>
@endsection
