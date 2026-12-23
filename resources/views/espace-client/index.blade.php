@extends('espace-client.layout')

@section('title', __('client_portal.my_cases'))

@section('portal-content')
@php
    $statuses = [
        'ouvert' => ['label' => __('client_portal.status_ouvert'), 'class' => 'bg-secondary-subtle text-secondary'],
        'en_cours' => ['label' => __('client_portal.status_en_cours'), 'class' => 'bg-info-subtle text-info'],
        'signe' => ['label' => __('client_portal.status_signe'), 'class' => 'bg-success-subtle text-success'],
        'archive' => ['label' => __('client_portal.status_archive'), 'class' => 'bg-warning-subtle text-warning'],
    ];
@endphp

<div class="container py-4" style="max-width: 1100px;">
    <div class="mb-3">
        <h2 class="fw-bold mb-1">{{ __('client_portal.welcome') }} {{ $client->display_name }}</h2>
        <div class="text-muted small">{{ __('client_portal.subtitle') }}</div>
    </div>

    @if($demandesPiecesCount > 0)
        <div class="alert alert-warning d-flex align-items-center mb-4">
            🔔 <strong class="ms-2">{{ __('client_portal.piece_requests', ['count' => $demandesPiecesCount]) }}</strong>
        </div>
    @endif

    <h6 class="text-uppercase text-muted fw-bold small mb-3">{{ __('client_portal.my_cases') }}</h6>

    <div class="row g-3 mb-4">
        @forelse($dossiers as $d)
            @php $st = $statuses[$d['statut']] ?? $statuses['ouvert']; @endphp
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100 rounded-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-semibold">{{ $d['reference'] }}</span>
                            <span class="badge rounded-pill {{ $st['class'] }}">{{ $st['label'] }}</span>
                        </div>
                        <h5 class="fw-bold mb-2">{{ ucfirst($d['type']) }} — {{ $d['objet'] }}</h5>
                        <div class="text-muted small mb-3">{{ __('client_portal.quality') }} : {{ $d['qualite'] }}</div>
                        <div class="p-3 rounded-3 mb-3 {{ $d['has_pending'] ? 'bg-warning-subtle' : 'bg-light' }}">
                            <div class="small text-muted">{{ __('client_portal.next_action') }}</div>
                            <div class="fw-semibold">{{ $d['next_action'] }}</div>
                        </div>
                        <a href="{{ route('espace-client.show', $d['id']) }}" class="btn btn-danger btn-sm">
                            {{ __('client_portal.view_case') }}
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 shadow-sm p-4 text-muted">{{ __('client_portal.no_cases') }}</div>
            </div>
        @endforelse
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100 rounded-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">{{ __('client_portal.published_docs') }}</h6>
                    @forelse($documentsPublies as $doc)
                        <div class="d-flex align-items-center mb-3">
                            <div class="me-3 p-2 bg-light rounded">📄</div>
                            <div>
                                <div class="fw-semibold">{{ __('client_portal.act_copy_of', ['type' => $doc['type']]) }}</div>
                                <div class="small text-muted">
                                    {{ __('client_portal.available_after_signature') }} · {{ $doc['reference'] }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small">{{ __('client_portal.no_published_docs') }}</div>
                    @endforelse

                    @foreach($recus as $recu)
                        <div class="d-flex justify-content-between align-items-center mb-3 border-top pt-3">
                            <div class="d-flex align-items-center">
                                <div class="me-3 p-2 bg-light rounded">🧾</div>
                                <div>
                                    <div class="fw-semibold">{{ $recu->reference }}</div>
                                    <div class="small text-muted">
                                        {{ $recu->date_paiement?->format('d/m/Y') }} · {{ __('client_portal.mode_' . $recu->mode_paiement) }}
                                    </div>
                                </div>
                            </div>
                            <a href="{{ route('client.payments.receipt', $recu) }}?inline=1"
                               target="_blank" class="btn btn-sm btn-outline-danger">PDF</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100 rounded-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">{{ __('client_portal.my_payments') }}</h6>
                    <div class="small text-muted mb-2">
                        @if($dossiers->count() === 1)
                            {{ $dossiers->first()['reference'] }}
                        @else
                            {{ __('client_portal.all_cases') }}
                        @endif
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">{{ __('client_portal.total_due') }}</span>
                        <span class="fw-semibold">{{ number_format($totalDuGlobal, 0, ',', ' ') }} DH</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">{{ __('client_portal.total_paid') }}</span>
                        <span class="fw-semibold text-success">{{ number_format($totalPayeGlobal, 0, ',', ' ') }} DH</span>
                    </div>
                    <div class="d-flex justify-content-between pt-3">
                        <span class="fw-bold">{{ __('client_portal.balance') }}</span>
                        <span class="fw-bold text-danger fs-5">{{ number_format($soldeGlobal, 0, ',', ' ') }} DH</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection