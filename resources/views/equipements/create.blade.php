@extends('layouts.main')
@section('title', __('messages.nouveau_bien'))

@section('content')
    <h1 class="h4 mb-3">{{ __('messages.nouveau_bien') }}</h1>
    @include('equipements.partials._asset-form', ['asset' => null])
@endsection