@extends('layouts.main')

@section('title', __('messages.modifier_employe'))

@section('content')
    <h1 class="h4 mb-3">{{ __('messages.modifier_employe') }} — {{ $employe->nomComplet() }}</h1>

    <form method="POST" action="{{ route('employes.update', $employe) }}" class="card card-body">
        @csrf
        @method('PUT')

        @include('employes._form')

        <div class="mt-4">
            <button class="btn btn-rouge">{{ __('messages.enregistrer') }}</button>
            <a href="{{ route('employes.show', $employe) }}" class="btn btn-outline-secondary">{{ __('messages.annuler') }}</a>
        </div>
    </form>
@endsection
