@extends('layouts.main')
@section('title', __('templates.list'))
@section('content')
    <h1 class="h3 mb-4">{{ __('templates.'.($template->exists ? 'edit' : 'new')) }}</h1>
    <form class="card p-4" method="POST" action="{{ $template->exists ? route('templates.update', $template) : route('templates.store') }}">
        @csrf
        @if($template->exists)
            @method('PUT')
        @endif
        <label for="title" class="form-label">{{ __('templates.title') }}</label>
        <input class="form-control" id="title" name="title" dir="auto" required maxlength="120" value="{{ old('title', $template->title) }}">
        @error('title') <div class="text-danger">{{ $message }}</div> @enderror
        <label for="locale" class="form-label mt-3">{{ __('templates.locale') }}</label>
        <select class="form-select" id="locale" name="locale">
            @foreach(['fr' => 'Français', 'en' => 'English', 'ar' => 'العربية'] as $code => $name)
                <option value="{{ $code }}" @selected(old('locale', $template->locale ?? app()->getLocale()) === $code)>{{ $name }}</option>
            @endforeach
        </select>
        @error('locale') <div class="text-danger">{{ $message }}</div> @enderror
        <label for="body" class="form-label mt-3">{{ __('templates.body') }}</label>
        <textarea class="form-control" id="body" name="body" rows="12" required maxlength="15000" dir="auto">{{ old('body', $template->body) }}</textarea>
        @error('body') <div class="text-danger">{{ $message }}</div> @enderror
        <div class="mt-4">
            <button class="btn btn-rouge">{{ __('templates.save') }}</button>
            <a class="btn btn-outline-secondary" href="{{ route('templates.index') }}">{{ __('templates.cancel') }}</a>
        </div>
    </form>
@endsection
