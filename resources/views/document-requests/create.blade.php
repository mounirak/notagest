@extends('layouts.main')
@section('title', __('document_requests.new'))
@section('content')
    <h1 class="h3 mb-4">{{ __('document_requests.new') }}</h1>

    <form method="GET" action="{{ route('document-requests.create') }}" class="card p-4 mb-3">
        <label class="form-label" for="dossier">{{ __('document_requests.fields.dossier_id') }}</label>
        <div class="d-flex gap-2">
            <select class="form-select" id="dossier" name="dossier_id" required>
                <option value="">{{ __('document_requests.choose_dossier') }}</option>
                @foreach($dossiers as $dossier)
                    <option value="{{ $dossier->id }}" @selected((string) $dossierId === (string) $dossier->id)>{{ $dossier->reference }}</option>
                @endforeach
            </select>
            <button class="btn btn-outline-secondary">{{ __('document_requests.load_parties') }}</button>
        </div>
        @error('dossier_id') <div class="text-danger mt-2">{{ $message }}</div> @enderror
    </form>

    @if($dossierId && $parties->isEmpty())
        <p class="alert alert-warning">{{ __('document_requests.no_parties') }}</p>
    @elseif($parties->isNotEmpty())
        <form method="POST" action="{{ route('document-requests.store', ['dossier_id' => $dossierId]) }}" class="card p-4 mb-3">
            @csrf
            <label class="form-label" for="party">{{ __('document_requests.fields.participation_id') }}</label>
            <select class="form-select" id="party" name="participation_id" required>
                <option value="">{{ __('document_requests.choose_party') }}</option>
                @foreach($parties as $party)
                    <option value="{{ $party->id }}" @selected((string) old('participation_id') === (string) $party->id)>{{ $party->client->display_name }} · {{ $party->qualite }}</option>
                @endforeach
            </select>
            @error('participation_id') <div class="text-danger">{{ $message }}</div> @enderror

            <label class="form-label mt-3" for="title">{{ __('document_requests.fields.title') }}</label>
            <input class="form-control" id="title" name="title" required maxlength="120" value="{{ old('title') }}" dir="auto">
            @error('title') <div class="text-danger">{{ $message }}</div> @enderror

            <label class="form-label mt-3" for="instructions">{{ __('document_requests.fields.instructions') }}</label>
            <textarea class="form-control" id="instructions" name="instructions" rows="4" maxlength="2000" dir="auto">{{ old('instructions') }}</textarea>
            @error('instructions') <div class="text-danger">{{ $message }}</div> @enderror

            <label class="form-label mt-3" for="due_on">{{ __('document_requests.fields.due_on') }}</label>
            <input class="form-control" type="date" id="due_on" name="due_on" value="{{ old('due_on') }}" min="{{ today()->toDateString() }}">
            @error('due_on') <div class="text-danger">{{ $message }}</div> @enderror

            <div class="mt-4"><button class="btn btn-rouge">{{ __('document_requests.save') }}</button></div>
        </form>
    @endif

    <a href="{{ route('document-requests.index') }}">{{ __('document_requests.back') }}</a>
@endsection
