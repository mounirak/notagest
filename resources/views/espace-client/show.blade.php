@extends('espace-client.layout')
@section('title', __('dossiers_ui.my_case'))
@section('content')
@php($types = ['vente'=>'sale','donation'=>'donation','succession'=>'succession','constitution'=>'incorporation','procuration'=>'proxy'])
@php($statuses = ['ouvert'=>'open','en_cours'=>'in_progress','signe'=>'signed','archive'=>'archived'])
<div class="ng-breadcrumb"><a href="{{ route('espace-client.index') }}">{{ __('dossiers_ui.my_cases') }}</a><span>/</span><bdi>{{ $dossier['reference'] }}</bdi></div>
<div class="ng-portal-heading"><h1>{{ __('dossiers_ui.'.$types[$dossier['type']]) }} — {{ $dossier['objet'] }} <span class="ng-case-status ng-status-{{ $dossier['statut'] }}">{{ __('dossiers_ui.'.$statuses[$dossier['statut']]) }}</span></h1><p>{{ __('dossiers_ui.your_role') }} : {{ $dossier['qualite'] }}</p></div>
<section class="ng-portal-card ng-portal-detail"><h2>{{ __('dossiers_ui.progress') }}</h2><p>{{ __('dossiers_ui.status_intro') }}</p><dl class="ng-portal-info"><div><dt>{{ __('dossiers_ui.reference') }}</dt><dd><bdi>{{ $dossier['reference'] }}</bdi></dd></div><div><dt>{{ __('dossiers_ui.status') }}</dt><dd>{{ __('dossiers_ui.'.$statuses[$dossier['statut']]) }}</dd></div><div><dt>{{ __('dossiers_ui.opened') }}</dt><dd><bdi>{{ $dossier['ouvert_le'] }}</bdi></dd></div><div><dt>{{ __('dossiers_ui.your_role') }}</dt><dd>{{ $dossier['qualite'] }}</dd></div></dl></section>
<a class="ng-btn ng-btn-outline ng-back-link" href="{{ route('espace-client.index') }}">{{ __('dossiers_ui.my_cases') }}</a>
@endsection
