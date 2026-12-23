@extends('layouts.main')
@section('title', __('sale_deeds.translations'))
@section('content')
    @php($isSale = ($acte->sale_snapshot['type'] ?? 'vente') === 'vente')
    <a href="{{ route('actes.show', $acte) }}">{{ __('actes.back') }}</a>
    <h1 class="h3 my-3">{{ __('sale_deeds.translations') }} · {{ strtoupper($locale) }}</h1>
    <p>{{ __('sale_deeds.translation_help') }}</p>

    <form method="POST" action="{{ route('actes.translation.update', [$acte, $locale]) }}" class="card p-3 p-md-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="revision" value="{{ $acte->revision }}">

        @foreach(['title' => __('actes.fields.title'), 'subject' => __($isSale ? 'sale_deeds.subject' : 'sale_deeds.deed_subject'), 'notary' => __('sale_deeds.notary')] as $field => $label)
            <label class="form-label mt-2" for="translated-{{ $field }}">{{ $label }}</label>
            <div class="small text-muted mb-1"><bdi>{{ $acte->sale_snapshot[$field] ?? $acte->{$field} }}</bdi></div>
            <input id="translated-{{ $field }}" class="form-control" name="{{ $field }}"
                   dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" value="{{ old($field, $translation[$field] ?? '') }}">
        @endforeach

        <label class="form-label mt-3" for="translated-body">{{ __($isSale ? 'sale_deeds.terms' : 'sale_deeds.deed_content') }}</label>
        <div class="small text-muted mb-1 text-break" dir="auto" style="white-space: pre-wrap">{{ $acte->body }}</div>
        <textarea id="translated-body" class="form-control" name="body" rows="6"
                  dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">{{ old('body', $translation['body'] ?? '') }}</textarea>

        @foreach(['sellers', 'buyers', 'other_parties'] as $group)
            @if($acte->sale_snapshot[$group])
                <h2 class="h5 mt-4">{{ __('sale_deeds.'.(!$isSale && $group === 'other_parties' ? 'case_parties' : $group)) }}</h2>
                @foreach($acte->sale_snapshot[$group] as $index => $party)
                    <fieldset class="border rounded p-3 mb-2">
                        <legend class="h6"><bdi>{{ $party['name'] }}</bdi></legend>
                        @foreach(['name', 'address', 'representative', 'role'] as $field)
                            @continue(($field === 'representative' && ! $party[$field]) || ($field === 'role' && $group !== 'other_parties'))
                            @php($fieldId = $group.'-'.$index.'-'.$field)
                            <label class="form-label mt-2" for="{{ $fieldId }}">{{ __('sale_deeds.'.$field) }}</label>
                            <div class="small text-muted mb-1"><bdi>{{ $party[$field] }}</bdi></div>
                            <input id="{{ $fieldId }}" class="form-control" name="parties[{{ $group }}][{{ $index }}][{{ $field }}]"
                                   dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}"
                                   value="{{ old('parties.'.$group.'.'.$index.'.'.$field, $translation['parties'][$group][$index][$field] ?? '') }}">
                        @endforeach
                    </fieldset>
                @endforeach
            @endif
        @endforeach
        <div class="mt-4"><button class="btn btn-rouge">{{ __('actes.save') }}</button></div>
    </form>
@endsection
