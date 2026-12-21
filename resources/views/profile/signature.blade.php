@extends('layouts.main')
@section('title', __('actes.profile_signature'))
@section('content')
    <a href="{{ route('profile.edit') }}">{{ __('messages.profil') }}</a>
    <h1 class="h3 my-3">{{ __('actes.profile_signature') }}</h1>
    <p>{{ __('actes.profile_signature_help') }}</p>

    @if($signature)
        <div class="card p-3 mb-3">
            <h2 class="h6">{{ __('actes.profile_signature_current') }}</h2>
            <img src="{{ $signature->dataUri() }}" alt="{{ __('actes.profile_signature_current') }}"
                 class="img-fluid align-self-start" style="max-height: 100px;">
            <form method="POST" action="{{ route('profile.signature.destroy') }}" class="mt-3">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger">{{ __('actes.profile_signature_remove') }}</button>
            </form>
        </div>
    @endif

    <form method="POST" action="{{ route('profile.signature.update') }}" enctype="multipart/form-data" class="card p-3">
        @csrf
        @method('PUT')
        @include('profile.partials.signature-upload')
        <div><button id="save-profile-signature" class="btn btn-rouge">{{ __('actes.profile_signature_save') }}</button></div>
    </form>
@endsection
