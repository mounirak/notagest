<div class="d-flex flex-wrap gap-2 my-3" aria-label="{{ __('sale_deeds.preview') }}">
    @foreach(['fr' => 'FR', 'en' => 'EN', 'ar' => 'العربية'] as $locale => $label)
        <a class="btn btn-outline-secondary" href="{{ route('actes.pdf', [$acte, $locale]) }}"
           target="_blank" rel="noopener">PDF · {{ $label }}</a>
    @endforeach
</div>
