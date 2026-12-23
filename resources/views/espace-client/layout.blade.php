@extends('layouts.main')

@push('styles')
    <link href="{{ asset('css/clients.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="client-portal-wrapper" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

    <div class="container-fluid py-3">
        @yield('portal-content')
    </div>
</div>
@endsection