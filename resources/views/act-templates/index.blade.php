@extends('layouts.main')
@section('title', __('templates.list'))
@section('content')
    <a class="d-inline-block mb-3" href="{{ route('actes.index') }}">{{ __('actes.heading') }}</a>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="h3">{{ __('templates.list') }}</h1>
        <a class="btn btn-rouge" href="{{ route('templates.create') }}">{{ __('templates.new') }}</a>
    </div>
    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @forelse($templates as $template)
        <article class="card p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <h2 class="h5 text-break"><bdi>{{ $template->title }}</bdi>
                    <span class="badge bg-light text-dark">{{ strtoupper($template->locale) }}</span>
                </h2>
                <a href="{{ route('templates.edit', $template) }}">{{ __('templates.edit') }}</a>
            </div>
            <details>
                <summary>{{ __('templates.preview') }}</summary>
                <div class="mt-3" style="white-space: pre-wrap; overflow-wrap: anywhere" lang="{{ $template->locale }}" dir="{{ $template->locale === 'ar' ? 'rtl' : 'ltr' }}">{{ $template->body }}</div>
            </details>
        </article>
    @empty
        <p class="card p-4 text-muted">{{ __('templates.empty') }}</p>
    @endforelse
    {{ $templates->links('pagination::bootstrap-5') }}
@endsection
