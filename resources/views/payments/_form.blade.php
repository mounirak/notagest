@php
    $participationsList = $participations ?? \App\Models\Participation::with(['client', 'dossier'])
        ->withSum(['payments as total_paye' => fn ($q) => $q->where('statut', 'valide')], 'montant')
        ->whereHas('client', fn ($q) => $q->where('is_active', true))
        ->orderByDesc('id')
        ->get();
@endphp

<div class="card border-0 shadow-sm">
    <div class="card-body">

        <h5 class="fw-bold mb-3">{{ __('payments_ui.new_payment') }}</h5>

        @if ($errors->any())
            <div class="alert alert-danger small">
                @foreach ($errors->all() as $error)
                    <div>• {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('payments.store') }}" method="POST" id="paymentForm">
            @csrf

            {{-- Dossier --}}
            <div class="mb-3">
                <label class="form-label fw-semibold">{{ __('payments_ui.dossier') }}</label>
                <select name="participation_id" id="participation_id" class="form-select" required>
                    <option value="">{{ __('payments_ui.select_participation') }}</option>
                    @foreach ($participationsList as $participation)
                        <option
                            value="{{ $participation->id }}"
                            data-client="{{ $participation->client?->display_name ?? 'Client' }}"
                            data-dossier="{{ $participation->dossier?->reference ?? ('Dossier #' . $participation->dossier_id) }}"
                            data-qualite="{{ $participation->qualite }}"
                            data-total="{{ $participation->montant_du }}"
                            data-paid="{{ $participation->total_paye ?? 0 }}"
                            @selected(old('participation_id') == $participation->id)
                        >
                            {{ $participation->dossier?->reference ?? 'Dossier #' . $participation->dossier_id }}
                            — {{ $participation->client?->display_name ?? 'Client' }}
                            ({{ $participation->qualite }})
                        </option>
                    @endforeach
                </select>
                @error('participation_id')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            {{-- Payeur --}}
            <div class="mb-3">
                <label class="form-label fw-semibold">{{ __('payments_ui.payer') }}</label>
                <input type="text" id="payeurDisplay" class="form-control" readonly placeholder="—">
            </div>

            {{-- Montant + Date --}}
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold">
                        {{ __('payments_ui.amount') }} <span class="text-danger">*</span>
                    </label>
                    <input type="number" name="montant" id="montantInput" class="form-control"
                           min="0.01" step="0.01" value="{{ old('montant') }}" placeholder="20 000" required>
                    @error('montant')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold">
                        {{ __('payments_ui.date') }} <span class="text-danger">*</span>
                    </label>
                    <input type="date" name="date_paiement" class="form-control"
                           value="{{ old('date_paiement', now()->format('Y-m-d')) }}" required>
                </div>
            </div>

            {{-- Mode de paiement --}}
            <div class="mb-3">
                <label class="form-label fw-semibold">{{ __('payments_ui.payment_method') }}</label>
                <div class="d-flex gap-2 flex-wrap">
                    @foreach (['especes' => 'cash', 'cheque' => 'cheque', 'virement' => 'transfer'] as $val => $labelKey)
                        <label class="btn btn-outline-secondary btn-sm flex-fill text-center">
                            <input type="radio" name="mode_paiement" value="{{ $val }}"
                                   class="d-none mode-radio" @checked(old('mode_paiement', 'especes') === $val) required>
                            {{ __('payments_ui.' . $labelKey) }}
                        </label>
                    @endforeach
                </div>
                @error('mode_paiement')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            {{-- Solde après règlement --}}
            <div class="d-flex justify-content-between align-items-center p-2 rounded bg-light mb-3">
                <span class="text-muted small">{{ __('payments_ui.balance_after') }}</span>
                <span class="fw-bold text-danger" id="soldeApres">0 DH</span>
            </div>

            <button type="submit" class="btn btn-danger w-100">
                {{ __('payments_ui.save_and_receipt') }}
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const select       = document.getElementById('participation_id');
    const payeur       = document.getElementById('payeurDisplay');
    const montantInput = document.getElementById('montantInput');
    const soldeApres   = document.getElementById('soldeApres');

    const formatDH = v => Math.max(0, Number(v || 0))
        .toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' DH';

    function currentData() {
        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) return null;
        return {
            client:  opt.dataset.client  || '—',
            dossier: opt.dataset.dossier || '—',
            qualite: opt.dataset.qualite || '',
            total:   Number(opt.dataset.total || 0),
            paid:    Number(opt.dataset.paid  || 0),
        };
    }

    function refresh() {
        const d = currentData();
        if (!d) {
            payeur.value = '';
            soldeApres.textContent = '0 DH';
            return;
        }
        payeur.value = d.client + (d.qualite ? ' (' + d.qualite + ')' : '');
        const reste = Math.max(0, d.total - d.paid);
        const montant = Number(montantInput.value || 0);
        soldeApres.textContent = formatDH(Math.max(0, reste - montant));
        montantInput.max = reste;
    }

    select.addEventListener('change', refresh);
    montantInput.addEventListener('input', refresh);

    document.querySelectorAll('.mode-radio').forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('.mode-radio').forEach(r => {
                r.closest('label').classList.remove('btn-danger', 'text-white');
                r.closest('label').classList.add('btn-outline-secondary');
            });
            const checked = document.querySelector('.mode-radio:checked');
            if (checked) {
                checked.closest('label').classList.remove('btn-outline-secondary');
                checked.closest('label').classList.add('btn-danger', 'text-white');
            }
        });
    });

    refresh();
});
</script>