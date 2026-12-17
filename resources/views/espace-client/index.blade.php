@extends('espace-client.layout')
@section('title', __('dossiers_ui.my_cases'))
@section('content')
@php($types = ['vente'=>'sale','donation'=>'donation','succession'=>'succession','constitution'=>'incorporation','procuration'=>'proxy'])
@php($statuses = ['ouvert'=>'open','en_cours'=>'in_progress','signe'=>'signed','archive'=>'archived'])
<div class="ng-portal-heading"><h1>{{ __('dossiers_ui.welcome') }} {{ $client->display_name }}</h1><p>{{ __('dossiers_ui.portal') }}</p></div>
<h2 class="ng-portal-label">{{ __('dossiers_ui.my_cases') }}</h2><div class="ng-portal-cards">@forelse($dossiers as $dossier)<article class="ng-portal-card"><div class="ng-portal-card-head"><bdi>{{ $dossier['reference'] }}</bdi><span class="ng-case-status ng-status-{{ $dossier['statut'] }}">{{ __('dossiers_ui.'.$statuses[$dossier['statut']]) }}</span></div><h3>{{ __('dossiers_ui.'.$types[$dossier['type']]) }} — {{ $dossier['objet'] }}</h3><p>{{ __('dossiers_ui.role') }} : {{ $dossier['qualite'] }}</p><p>{{ __('dossiers_ui.opened_on') }} : <bdi>{{ $dossier['ouvert_le'] }}</bdi></p><a class="ng-btn ng-btn-primary" href="{{ route('espace-client.show',$dossier['id']) }}">{{ __('dossiers_ui.open_case') }}</a></article>@empty<div class="ng-portal-card"><p>{{ __('dossiers_ui.no_cases') }}</p></div>@endforelse</div>
@endsection
