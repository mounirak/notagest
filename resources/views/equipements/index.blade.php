@extends('layouts.main')

@section('title', __('messages.equipements'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-0">{{ __('messages.equipements') }}</h1>
        <small class="text-muted">{{ __('messages.inventaire_incidents') }}</small>
    </div>
    <div class="d-flex gap-2">
        @role('secretaire|notaire')
        <a href="{{ route('equipements.create') }}" class="btn btn-outline-danger">
            + {{ __('messages.nouveau_bien') }}
        </a>
        @endrole
        <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalIncident">
            {{ __('messages.declarer_incident') }}
        </button>
    </div>
</div>

{{-- Flash messages --}}
@if(session('ok'))
    <div class="alert alert-success">{{ session('ok') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
@endif

{{-- Onglets --}}
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'inventaire' ? 'active' : '' }}"
           href="{{ route('equipements.index', ['tab' => 'inventaire']) }}">
            {{ __('messages.inventaire') }}
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'incidents' ? 'active' : '' }}"
           href="{{ route('equipements.index', ['tab' => 'incidents']) }}">
            {{ __('messages.incidents') }}
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'consommables' ? 'active' : '' }}"
           href="{{ route('equipements.index', ['tab' => 'consommables']) }}">
            {{ __('messages.consommables') }}
        </a>
    </li>
</ul>

@if($tab === 'inventaire')
    @include('equipements.partials._inventaire-table')
    <div class="row g-3 mt-2">
        <div class="col-md-6">
            @include('equipements.partials._incident-card')
        </div>
        <div class="col-md-6">
            @include('equipements.partials._intervention-card')
        </div>
    </div>
@elseif($tab === 'incidents')
    @include('equipements.partials._incidents-list')
@else
    @include('equipements.partials._consommables-table')
@endif

{{-- Modal déclarer incident --}}
<div class="modal fade" id="modalIncident" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('incidents.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('messages.declarer_incident') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label">{{ __('messages.bien') }}</label>
                    <select name="asset_id" class="form-select" required>
                        @foreach(\App\Models\Asset::orderBy('inventory_code')->get() as $a)
                            <option value="{{ $a->id }}">{{ $a->inventory_code }} — {{ $a->designation }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('messages.description') }}</label>
                    <textarea name="description" class="form-control" required></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('messages.date_incident') }}</label>
                    <input type="date" name="incident_date" class="form-control"
                           value="{{ now()->toDateString() }}" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('messages.photo') }}</label>
                    <input type="file" name="photo" accept="image/*" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-danger">{{ __('messages.enregistrer') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection