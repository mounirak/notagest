@extends('layouts.main')
@section('title', __('document_requests.heading'))
@section('content')
    <h1 class="h3 mb-4">{{ __('document_requests.heading') }}</h1>
    <p class="alert alert-info">{{ __('document_requests.unavailable') }}</p>
@endsection
