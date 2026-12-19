@extends('layouts.main')
@section('title', __('document_versions.heading'))
@section('content')
    <h1 class="h3 mb-4">{{ __('document_versions.heading') }}</h1>

    @forelse($requests as $item)
        <article class="card p-3 mb-2">
            <h2 class="h5">
                <a href="{{ route('document-versions.show', $item) }}"><bdi>{{ $item->title }}</bdi></a>
            </h2>
            <div><bdi>{{ $item->reference }}</bdi> · {{ __('document_requests.statuses.'.$item->status) }}</div>
            @if($item->due_on)
                <div class="text-muted">{{ __('document_requests.fields.due_on') }} · {{ $item->due_on->format('Y-m-d') }}</div>
            @endif
        </article>
    @empty
        <p class="text-muted">{{ __('document_requests.empty') }}</p>
    @endforelse

    {{ $requests->links('pagination::bootstrap-5') }}
@endsection
