@extends('layouts.main')
@section('title', $acte->title)
@section('content')
    <a href="{{ route('actes.index') }}">{{ __('actes.heading') }}</a>
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mt-3">
        <div>
            <h1 class="h3 text-break"><bdi>{{ $acte->title }}</bdi></h1>
            <a href="{{ route('dossiers.show', $acte->dossier) }}"><bdi>{{ $acte->dossier->reference }}</bdi></a>
            · {{ __('actes.statuses.'.$acte->status) }}
        </div>
        @if($canEdit && $acte->status === \App\Models\Acte::DRAFT)
            <form method="POST" action="{{ route('actes.translation.auto', $acte) }}" class="d-flex flex-wrap gap-2 align-items-center">
                @csrf
                <input type="hidden" name="revision" value="{{ $acte->revision }}">
                <button class="btn btn-outline-primary">{{ __('sale_deeds.auto_translate') }}</button>
                <small class="text-muted">{{ __('sale_deeds.auto_translation_help') }}</small>
            </form>
            <a class="btn btn-outline-secondary" href="{{ route('actes.edit', $acte) }}">{{ __('actes.edit') }}</a>
        @endif
    </div>

    @if($acte->validated_at)
        <p class="mb-1">{{ __('actes.validated_at') }} · {{ $acte->validated_at->format('d/m/Y H:i') }}</p>
    @endif
    @if($acte->signed_on)
        <p>{{ __('actes.fields.signed_on') }} · {{ $acte->signed_on->format('d/m/Y') }}</p>
        <p class="alert alert-info">{{ __('actes.locked') }}</p>
    @endif

    @if($acte->sale_snapshot !== null)
        @include('actes.pdf-links')
        @php
            $missingTranslations = collect(['fr', 'en', 'ar'])->reject(
                fn ($locale) => $locale === $acte->locale || filled($acte->sale_snapshot['translations'][$locale]['body'] ?? null)
            );
        @endphp
        @if($missingTranslations->isNotEmpty())
            <p class="form-text">{{ __('sale_deeds.missing_body_translations', ['languages' => $missingTranslations->map(fn ($locale) => strtoupper($locale))->implode(', ')]) }}</p>
        @endif
        @if($acte->hasSignedPdf() && auth()->user()->hasRole('notaire') && auth()->id() === (int) $acte->dossier->notaire_id)
            <a class="btn btn-rouge mb-3" href="{{ route('actes.publication.edit', $acte) }}">
                {{ __('acte_publications.heading') }}
            </a>
        @endif
        @if($canEdit && $acte->status === \App\Models\Acte::DRAFT)
            <div class="d-flex flex-wrap gap-2 my-3" aria-label="{{ __('sale_deeds.translations') }}">
                @foreach(['fr' => 'FR', 'en' => 'EN', 'ar' => 'العربية'] as $locale => $label)
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('actes.translation.edit', [$acte, $locale]) }}">
                        {{ __('sale_deeds.translations') }} · {{ $label }}
                    </a>
                @endforeach
            </div>
        @endif
    @endif

    <article class="card p-4 my-3" dir="{{ $acte->locale === 'ar' ? 'rtl' : 'ltr' }}"
             lang="{{ $acte->locale }}" style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $acte->body }}</article>

    @if($canDecide && $acte->status === \App\Models\Acte::DRAFT)
        <form method="POST" action="{{ route('actes.validate', $acte) }}">
            @csrf
            <input type="hidden" name="revision" value="{{ $acte->revision }}">
            <button class="btn btn-rouge">{{ __('actes.validate') }}</button>
        </form>
    @elseif($canDecide && $acte->status === \App\Models\Acte::VALIDATED)
        <div class="card p-3">
            <form method="POST" action="{{ route('actes.sign', $acte) }}">
                @csrf
                <input type="hidden" name="revision" value="{{ $acte->revision }}">
                <label class="form-label" for="signed_on">{{ __('actes.fields.signed_on') }}</label>
                <div class="d-flex flex-wrap gap-2">
                    <input class="form-control w-auto" id="signed_on" name="signed_on" type="date"
                           value="{{ old('signed_on') }}" max="{{ today()->toDateString() }}" required>
                </div>
                @if($acte->sale_snapshot !== null)
                    @if($signatureVersion)
                        <input type="hidden" name="use_profile_signature" value="0">
                        <input type="hidden" name="signature_version" value="{{ $signatureVersion }}">
                        <label class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" name="use_profile_signature" value="1"
                                   @checked((bool) old('use_profile_signature', true))>
                            {{ __('actes.use_profile_signature') }}
                        </label>
                    @else
                        <p class="form-text mt-2">{{ __('actes.profile_signature_missing') }}</p>
                    @endif
                    <div class="mt-2">
                        <a href="{{ route('profile.signature.edit') }}">{{ __('actes.profile_signature') }}</a>
                    </div>
                @endif
                <button class="btn btn-rouge mt-2">{{ __('actes.sign') }}</button>
            </form>
            <form method="POST" action="{{ route('actes.reopen', $acte) }}" class="mt-3">
                @csrf
                <input type="hidden" name="revision" value="{{ $acte->revision }}">
                <button class="btn btn-outline-secondary">{{ __('actes.reopen') }}</button>
            </form>
        </div>
    @endif
@endsection
