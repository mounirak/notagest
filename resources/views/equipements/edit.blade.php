@extends('layouts.main')
@section('title', __('messages.modifier_bien'))

@section('content')
    <h1 class="h4 mb-3">{{ __('messages.modifier_bien') }} — {{ $asset->inventory_code }}</h1>
    @include('equipements.partials._asset-form', ['asset' => $asset])
@endsection