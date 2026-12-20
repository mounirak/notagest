@extends('clients.layout')
@section('title', $client->display_name)
@section('content')
<div class="ng-breadcrumb"><a href="{{ route('clients.index') }}">{{ __('clients_ui.clients') }}</a><span>/</span>{{ __('clients_ui.details') }}</div>
<div class="ng-heading"><div><h1>{{ $client->display_name }}</h1><p>{{ __('clients_ui.details') }}</p></div><a class="ng-btn ng-btn-outline" href="{{ route('clients.index') }}">{{ __('clients_ui.back') }}</a></div>
<div class="ng-show-panel">@include('clients.detail', ['client'=>$client])</div>
@endsection
