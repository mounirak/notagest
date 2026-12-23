@extends('layouts.main')
@section('title', __('document_versions.heading'))
@section('content')
    <h1 class="h3 mb-4">{{ __('document_versions.heading') }}</h1>

    <h2 class="h5">{{ __('acte_publications.published_deeds') }}</h2>
    @forelse($publishedDeeds as $deed)
        <article class="card p-3 mb-2">
            <h3 class="h6"><bdi>{{ $deed->title }}</bdi></h3>
            <div><bdi>{{ $deed->sale_snapshot['reference'] }}</bdi> · {{ $deed->signed_on->format('d/m/Y') }}</div>
            <div class="d-flex flex-wrap gap-2 mt-3">
                @foreach(['fr' => 'FR', 'en' => 'EN', 'ar' => 'العربية'] as $locale => $label)
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('actes.published.pdf', [$deed, $locale]) }}"
                       target="_blank" rel="noopener">PDF · {{ $label }}</a>
                @endforeach
            </div>
        </article>
    @empty
        <p class="text-muted">{{ __('acte_publications.none') }}</p>
    @endforelse
    {{ $publishedDeeds->appends(request()->except('actes_page'))->links('pagination::bootstrap-5') }}

    <h2 class="h5 mt-4">{{ __('document_requests.heading') }}</h2>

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

    {{ $requests->appends(request()->except('page'))->links('pagination::bootstrap-5') }}
@endsection
