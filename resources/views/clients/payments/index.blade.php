@extends('clients.layout')

@section('title', __('client_portal.my_payments'))

@section('content')
<div class="container-fluid py-3">

    {{-- Header --}}
    <div class="mb-3">
        <h2 class="fw-bold mb-1">{{ __('client_portal.my_payments') }}</h2>
        <p class="text-muted mb-0">
            {{ __('client_portal.my_payments_subtitle', ['name' => $client->display_name]) }}
        </p>
    </div>

    {{-- 3 Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">{{ __('client_portal.total_due') }}</small>
                    <h3 class="fw-bold mb-0 mt-2">
                        {{ number_format($totalDu, 0, ',', ' ') }} DH
                    </h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">{{ __('client_portal.total_paid') }}</small>
                    <h3 class="fw-bold mb-0 mt-2 text-success">
                        {{ number_format($totalPaye, 0, ',', ' ') }} DH
                    </h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">{{ __('client_portal.remaining_balance') }}</small>
                    <h3 class="fw-bold mb-0 mt-2 text-danger">
                        {{ number_format($solde, 0, ',', ' ') }} DH
                    </h3>
                </div>
            </div>
        </div>
    </div>

    {{-- Participations / Dossiers --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-semibold">{{ __('client_portal.my_cases') }}</h5>
        </div>
        <div class="card-body p-0">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('client_portal.dossier') }}</th>
                        <th>{{ __('client_portal.quality') }}</th>
                        <th class="text-end">{{ __('client_portal.amount_due') }}</th>
                        <th class="text-end">{{ __('client_portal.total_paid') }}</th>
                        <th class="text-end">{{ __('client_portal.balance') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($participations as $participation)
                    @php
                        $paid = (float) ($participation->total_paye ?? 0);
                        $soldeP = max(0, (float) $participation->montant_du - $paid);
                    @endphp
                    <tr>
                        <td class="fw-semibold">
                            {{ $participation->dossier?->reference ?? '—' }}
                            <div class="small text-muted">
                                {{ $participation->dossier?->objet ?? '' }}
                            </div>
                        </td>
                        <td>{{ $participation->qualite }}</td>
                        <td class="text-end">
                            {{ number_format($participation->montant_du, 0, ',', ' ') }} DH
                        </td>
                        <td class="text-end text-success">
                            {{ number_format($paid, 0, ',', ' ') }} DH
                        </td>
                        <td class="text-end fw-bold {{ $soldeP > 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format($soldeP, 0, ',', ' ') }} DH
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            {{ __('client_portal.no_linked_cases') }}
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Reçus --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-semibold">{{ __('client_portal.my_receipts') }}</h5>
        </div>
        <div class="card-body p-0">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('client_portal.receipt') }}</th>
                        <th>{{ __('client_portal.dossier') }}</th>
                        <th class="text-end">{{ __('client_portal.amount') }}</th>
                        <th>{{ __('client_portal.mode') }}</th>
                        <th>{{ __('client_portal.date') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($payments as $payment)
                    <tr>
                        <td class="fw-semibold">{{ $payment->reference }}</td>
                        <td>
                            {{ $payment->participation?->dossier?->reference ?? '—' }}
                        </td>
                        <td class="text-end fw-semibold">
                            {{ number_format($payment->montant, 0, ',', ' ') }} DH
                        </td>
                        <td>
                            @switch($payment->mode_paiement)
                                @case('especes') {{ __('client_portal.mode_especes') }} @break
                                @case('cheque') {{ __('client_portal.mode_cheque') }} @break
                                @case('virement') {{ __('client_portal.mode_virement') }} @break
                            @endswitch
                        </td>
                        <td>{{ $payment->date_paiement?->format('d/m/Y') }}</td>
                        <td class="text-end">
                            <a href="{{ route('client.payments.receipt', $payment) }}?inline=1"
                               target="_blank"
                               class="btn btn-sm btn-outline-secondary">
                                {{ __('client_portal.receipt_pdf') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            {{ __('client_portal.no_receipts') }}
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="card-footer bg-white">
                {{ $payments->links() }}
            </div>
        @endif
    </div>

</div>
@endsection