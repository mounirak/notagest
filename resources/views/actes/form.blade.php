@extends('layouts.main')
@section('title', __($acte->exists ? 'actes.edit' : 'actes.new'))
@section('content')
    <a href="{{ $acte->exists ? route('actes.show', $acte) : route('actes.index') }}">{{ __('actes.back') }}</a>
    <h1 class="h3 mt-3 mb-4">{{ __($acte->exists ? 'actes.edit' : ($saleMode ? 'sale_deeds.new' : ($structured ? 'sale_deeds.new_structured' : 'actes.new'))) }}</h1>

    @unless($acte->exists)
        @if($templates->isNotEmpty())
            <form method="GET" action="{{ route('actes.create') }}" class="card p-3 mb-3">
                @if($saleMode)
                    <input type="hidden" name="vente" value="1">
                @elseif($structured)
                    <input type="hidden" name="structure" value="1">
                @endif
                <label for="template_id" class="form-label">{{ __('actes.template') }}</label>
                <div class="d-flex gap-2">
                    <select class="form-select" id="template_id" name="template_id">
                        <option value="">{{ __('actes.blank') }}</option>
                        @foreach($templates as $option)
                            <option value="{{ $option->id }}" @selected($template?->id === $option->id)>
                                {{ $option->title }} · {{ strtoupper($option->locale) }}
                            </option>
                        @endforeach
                    </select>
                    <button class="btn btn-outline-secondary">{{ __('actes.load') }}</button>
                </div>
            </form>
        @endif
        @if($dossiers->isEmpty())
            <p class="alert alert-info">{{ __('actes.no_cases') }}</p>
        @endif
    @endunless

    @if($acte->exists || $structured || $dossiers->isNotEmpty())
        <form class="card p-4" method="POST" action="{{ $acte->exists ? route('actes.update', $acte) : route('actes.store') }}">
            @csrf
            @if($acte->exists)
                @method('PUT')
                <input type="hidden" name="revision" value="{{ old('revision', $acte->revision) }}">
                @if(in_array($acte->dossier->type, \App\Models\Dossier::TYPES, true))
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="refresh_sale" value="1"
                               @checked(old('refresh_sale', request()->boolean('preparer_pdf')))>
                        {{ __($acte->sale_snapshot === null ? ($acte->dossier->type === 'vente' ? 'sale_deeds.prepare' : 'sale_deeds.prepare_deed') : 'sale_deeds.refresh') }}
                    </label>
                    <p class="form-text mb-3">
                        {{ __($acte->dossier->type === 'vente' ? 'sale_deeds.form_help' : 'sale_deeds.structured_help') }}
                        <a href="{{ route('dossiers.show', $acte->dossier) }}" target="_blank" rel="noopener">{{ __('sale_deeds.open_case') }}</a>
                    </p>
                @endif
            @else
                <input type="hidden" name="template_id" value="{{ old('template_id', $template?->id) }}">
                @if($saleMode)
                    <input type="hidden" name="sale_mode" value="1">
                    <p class="form-text">{{ __('sale_deeds.form_help') }}</p>
                @elseif($structured)
                    <label class="form-label" for="deed_type">{{ __('sale_deeds.deed_type') }}</label>
                    <select class="form-select mb-2" id="deed_type" name="deed_type" required>
                        <option value="">{{ __('sale_deeds.choose_type') }}</option>
                        @foreach(\App\Models\Dossier::TYPES as $type)
                            <option value="{{ $type }}" @selected(old('deed_type') === $type)>{{ __('sale_deeds.types.'.$type) }}</option>
                        @endforeach
                    </select>
                    <p class="form-text">{{ __('sale_deeds.structured_help') }}</p>
                @endif
                <label class="form-label" for="dossier_id">{{ __('actes.fields.dossier_id') }}</label>
                <select class="form-select mb-3" id="dossier_id" name="dossier_id" required>
                    <option value="" data-placeholder="{{ __('actes.choose_case') }}"
                            data-empty="{{ __('sale_deeds.no_matching_case') }}">{{ __('actes.choose_case') }}</option>
                    @foreach($dossiers as $dossier)
                        <option value="{{ $dossier->id }}" data-type="{{ $dossier->type }}"
                                @if($structured)
                                    data-preview="{{ route('actes.sale-preview', $dossier) }}"
                                    data-dossier="{{ route('dossiers.show', $dossier) }}"
                                @endif
                                @selected((string) old('dossier_id') === (string) $dossier->id)>
                            {{ $dossier->reference }} · {{ $dossier->objet }}
                        </option>
                    @endforeach
                </select>
                @if($structured)
                    @include('actes.sale-summary')
                @endif
            @endif

            <label class="form-label" for="title">{{ __('actes.fields.title') }}</label>
            <input class="form-control" id="title" name="title" dir="auto" required maxlength="120" value="{{ old('title', $acte->title) }}">
            <label class="form-label mt-3" for="locale">{{ __('actes.fields.locale') }}</label>
            <select class="form-select" id="locale" name="locale">
                @foreach(['fr' => 'Français', 'en' => 'English', 'ar' => 'العربية'] as $code => $name)
                    <option value="{{ $code }}" @selected(old('locale', $acte->locale ?? app()->getLocale()) === $code)>{{ $name }}</option>
                @endforeach
            </select>
            <label class="form-label mt-3" for="body">{{ __('actes.fields.body') }}</label>
            <textarea class="form-control" id="body" name="body" dir="auto" required rows="12" maxlength="15000">{{ old('body', $acte->body) }}</textarea>
            <div class="mt-4"><button class="btn btn-rouge">{{ __('actes.save') }}</button></div>
        </form>
    @endif
@endsection
