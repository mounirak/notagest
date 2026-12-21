@extends('layouts.main')
@section('title', __('actes.heading'))
@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h3 mb-0">{{ __('actes.heading') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('templates.index') }}">{{ __('templates.list') }}</a>
            <a class="btn btn-rouge" href="{{ route('actes.create') }}">{{ __('actes.new') }}</a>
            <a class="btn btn-rouge" href="{{ route('actes.create', ['structure' => 1]) }}">{{ __('sale_deeds.new_structured') }}</a>
        </div>
    </div>

    @forelse($actes as $acte)
        <article class="card p-3 mb-2">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <a href="{{ route('actes.show', $acte) }}"><bdi>{{ $acte->title }}</bdi></a>
                <span>{{ __('actes.statuses.'.$acte->status) }}</span>
            </div>
            <div class="text-muted"><bdi>{{ $acte->dossier->reference }}</bdi> · {{ strtoupper($acte->locale) }}</div>
            @if($acte->sale_snapshot !== null)
                @include('actes.pdf-links')
            @elseif(in_array($acte->dossier->type, \App\Models\Dossier::TYPES, true) && $acte->status === \App\Models\Acte::DRAFT)
                @can('update', $acte->dossier)
                    <div class="mt-2">
                        <a class="btn btn-outline-secondary" href="{{ route('actes.edit', ['acte' => $acte, 'preparer_pdf' => 1]) }}">
                            {{ __($acte->dossier->type === 'vente' ? 'sale_deeds.prepare' : 'sale_deeds.prepare_deed') }}
                        </a>
                    </div>
                @endcan
            @endif
        </article>
    @empty
        <p>{{ __('actes.empty') }}</p>
    @endforelse
    {{ $actes->links('pagination::bootstrap-5') }}
@endsection
