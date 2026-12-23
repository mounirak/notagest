@extends('clients.layout')

@section('title', 'Nouveau règlement')

@section('content')
<div class="container py-4" style="max-width: 600px;">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold mb-0">Nouveau règlement</h2>
        <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">
            Retour
        </a>
    </div>

    @include('payments._form')

</div>
@endsection