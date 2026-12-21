@extends('layouts.main')
@section('title', __('acte_publications.heading'))
@section('content')
    <a href="{{ route('actes.show', $acte) }}">{{ __('actes.back') }}</a>
    <h1 class="h3 mt-3">{{ __('acte_publications.heading') }}</h1>
    <p><bdi>{{ $acte->title }}</bdi> · <bdi>{{ $acte->sale_snapshot['reference'] }}</bdi></p>

    @if($recipients->isEmpty())
        <p class="alert alert-info">{{ __('acte_publications.no_recipients') }}</p>
    @endif
    @if($recipients->isNotEmpty() || $hasStoredRecipients)
        <p>{{ __('acte_publications.help') }}</p>
        <form method="POST" action="{{ route('actes.publication.update', $acte) }}" class="card p-3">
            @csrf
            @method('PUT')
            @foreach($recipients as $accountId => $party)
                <label class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="recipients[]" value="{{ $accountId }}"
                           @checked(in_array($accountId, (array) old('recipients', $selected), false))>
                    <span class="form-check-label">
                        <bdi>{{ $party->client->display_name }}</bdi> · <bdi>{{ $party->qualite }}</bdi>
                        <small class="d-block text-muted"><bdi>{{ $party->client->user->email }}</bdi></small>
                    </span>
                </label>
            @endforeach
            <div><button class="btn btn-rouge">{{ __('acte_publications.publish') }}</button></div>
        </form>
    @endif
@endsection
