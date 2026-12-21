<section class="rounded border bg-light p-3 mb-3" id="sale-summary" hidden aria-labelledby="sale-summary-title"
         data-load-error="{{ __('sale_deeds.preview_error') }}">
    <div class="d-flex flex-wrap justify-content-between gap-2">
        <h2 class="h6" id="sale-summary-title">{{ __('sale_deeds.case_details') }}</h2>
        <a id="sale-case-link" target="_blank" rel="noopener">{{ __('sale_deeds.open_case') }}</a>
    </div>
    <p id="sale-summary-message" role="status" hidden></p>
    <div id="sale-summary-fields" hidden>
    <dl class="row mb-0">
        @foreach(['reference' => 'case_ref', 'notary' => 'notary', 'subject' => 'deed_subject', 'sellers' => 'sellers', 'buyers' => 'buyers', 'other_parties' => 'case_parties'] as $field => $label)
            <dt class="col-sm-4" data-summary-label="{{ $field }}">{{ __('sale_deeds.'.$label) }}</dt>
            <dd class="col-sm-8 text-break" data-summary-content="{{ $field }}"><bdi data-sale-value="{{ $field }}"></bdi></dd>
        @endforeach
    </dl>
    </div>
</section>
<script>
    (() => {
        const select = document.getElementById('dossier_id');
        const type = document.getElementById('deed_type');
        const summary = document.getElementById('sale-summary');
        const fields = document.getElementById('sale-summary-fields');
        const message = document.getElementById('sale-summary-message');
        const link = document.getElementById('sale-case-link');
        let pending;

        async function showSale() {
            pending?.abort();
            const { preview, dossier } = select.selectedOptions[0].dataset;
            summary.hidden = !preview;
            fields.hidden = true;
            message.hidden = true;
            if (!preview) return;
            link.href = dossier;
            pending = new AbortController();
            const { signal } = pending;

            try {
                const response = await fetch(preview, {
                    signal,
                    headers: { Accept: 'application/json' },
                });
                const data = await response.json();
                if (signal.aborted) return;
                if (!response.ok) {
                    message.textContent = data.errors?.dossier_id?.[0] ?? summary.dataset.loadError;
                    message.hidden = false;
                    return;
                }
                fields.querySelectorAll('[data-sale-value]').forEach((value) => {
                    const content = data[value.dataset.saleValue];
                    value.textContent = Array.isArray(content) ? content.join(' · ') : content;
                    const hidden = Array.isArray(content) && content.length === 0;
                    for (const element of fields.querySelectorAll(`[data-summary-label="${value.dataset.saleValue}"], [data-summary-content="${value.dataset.saleValue}"]`)) {
                        element.classList.toggle('d-none', hidden);
                    }
                });
                fields.hidden = false;
            } catch (error) {
                if (signal.aborted) return;
                message.textContent = summary.dataset.loadError;
                message.hidden = false;
            }
        }

        select.addEventListener('change', showSale);
        function filterCases() {
            if (type) {
                for (const option of select.options) {
                    if (!option.value) continue;
                    option.disabled = option.hidden = option.dataset.type !== type.value;
                    if (option.disabled && option.selected) select.value = '';
                }
                const placeholder = select.options[0];
                const hasMatchingCase = Array.from(select.options).some(option => option.value && !option.disabled);
                placeholder.textContent = type.value && !hasMatchingCase ? placeholder.dataset.empty : placeholder.dataset.placeholder;
            }
            showSale();
        }
        type?.addEventListener('change', filterCases);
        filterCases();
    })();
</script>
