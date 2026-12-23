@extends('espace-client.layout')

@section('title', __('client_portal.my_cases') . ' · ' . $dossier['reference'])

@section('portal-content')
@php
    $statuses = [
        'ouvert' => ['label' => __('client_portal.status_ouvert'), 'class' => 'bg-secondary-subtle text-secondary'],
        'en_cours' => ['label' => __('client_portal.status_en_cours'), 'class' => 'bg-info-subtle text-info'],
        'signe' => ['label' => __('client_portal.status_signe'), 'class' => 'bg-success-subtle text-success'],
        'archive' => ['label' => __('client_portal.status_archive'), 'class' => 'bg-warning-subtle text-warning'],
    ];
    $st = $statuses[$dossier['statut']] ?? $statuses['ouvert'];
@endphp

<div class="container py-4" style="max-width: 1100px;">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)<div>• {{ $error }}</div>@endforeach
        </div>
    @endif

    <div class="small text-muted mb-2">
        <a href="{{ route('espace-client.index') }}" class="text-decoration-none text-muted">{{ __('client_portal.my_cases') }}</a>
        / <strong class="text-dark">{{ $dossier['reference'] }}</strong>
    </div>

    <div class="mb-4">
        <h2 class="fw-bold mb-1">
            {{ ucfirst($dossier['type']) }} — {{ $dossier['objet'] }}
            <span class="badge rounded-pill {{ $st['class'] }} fs-6 align-middle">{{ $st['label'] }}</span>
        </h2>
        <div class="text-muted small">{{ __('client_portal.quality') }} : {{ $dossier['qualite'] }}</div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8 d-flex flex-column gap-3">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">{{ __('client_portal.case_progress') }}</h6>
                    @foreach($steps as $i => $step)
                        <div class="d-flex mb-3">
                            <div class="me-3">
                                @if($step['state'] === 'done')
                                    <span class="badge rounded-circle bg-success">✓</span>
                                @elseif($step['state'] === 'current')
                                    <span class="badge rounded-circle bg-danger">{{ $i + 1 }}</span>
                                @else
                                    <span class="badge rounded-circle bg-light text-dark border">{{ $i + 1 }}</span>
                                @endif
                            </div>
                            <div>
                                <div class="fw-semibold {{ $step['state'] === 'todo' ? 'text-muted' : '' }}">{{ $step['label'] }}</div>
                                @if(!empty($step['sub']))
                                    <div class="small {{ $step['state'] === 'current' ? 'text-danger' : 'text-muted' }}">{{ $step['sub'] }}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">{{ __('client_portal.requested_docs') }}</h6>

                    @forelse($requests as $r)
                        <div class="d-flex justify-content-between align-items-center py-3 border-bottom">
                            <div class="d-flex align-items-start">
                                <div class="me-3 p-2 bg-light rounded">📄</div>
                                <div>
                                    <div class="fw-semibold">{{ $r['title'] }}</div>
                                    @if($r['latest'])
                                        <div class="small text-muted">
                                            {{ __('client_portal.version') }} {{ $r['latest']->number }} ·
                                            {{ $r['latest']->created_at?->format('d/m/Y') }}
                                        </div>
                                    @else
                                        <div class="small text-muted">
                                            {{ __('client_portal.requested_on') }} {{ $r['created_at']?->format('d/m/Y') }}
                                        </div>
                                    @endif
                                    @if($r['status'] === 'rejected' && $r['latest']?->rejection_reason)
                                        <div class="small text-danger mt-1">
                                            {{ __('client_portal.reason') }} : {{ $r['latest']->rejection_reason }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="text-end">
                                @if($r['status'] === 'accepted')
                                    <span class="badge rounded-pill bg-success-subtle text-success">✓ {{ __('client_portal.accepted') }}</span>
                                @elseif($r['status'] === 'rejected')
                                    <span class="badge rounded-pill bg-danger-subtle text-danger mb-2">! {{ __('client_portal.correction_requested') }}</span>
                                    <form action="{{ route('espace-client.documents.upload', $r['id']) }}" method="POST" enctype="multipart/form-data">
                                        @csrf
                                        <label class="btn btn-danger btn-sm mb-0">
                                            {{ __('client_portal.upload_new_version') }}
                                            <input type="file" name="file" class="d-none" onchange="this.form.submit()" required>
                                        </label>
                                    </form>
                                @elseif($r['status'] === 'submitted')
                                    <span class="badge rounded-pill bg-warning-subtle text-warning">⏳ {{ __('client_portal.pending_verification') }}</span>
                                @else
                                    <span class="badge rounded-pill bg-light text-dark border mb-2">○ {{ __('client_portal.requested_status') }}</span>
                                    <form action="{{ route('espace-client.documents.upload', $r['id']) }}" method="POST" enctype="multipart/form-data">
                                        @csrf
                                        <label class="btn btn-outline-secondary btn-sm mb-0">
                                            {{ __('client_portal.upload') }}
                                            <input type="file" name="file" class="d-none" onchange="this.form.submit()" required>
                                        </label>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small">{{ __('client_portal.no_requested_docs') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4 d-flex flex-column gap-3">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">{{ __('client_portal.accepted_formats') }}</h6>
                    <div class="border border-danger border-2 rounded-3 text-center p-4" style="border-style: dashed !important;">
                        <div class="fs-4 mb-1">⬆️</div>
                        <div class="small text-muted">{{ __('client_portal.formats_help') }}</div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">{{ __('client_portal.my_payments') }}</h6>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">{{ __('client_portal.total_due') }}</span>
                        <span class="fw-semibold">{{ number_format($totalDu, 0, ',', ' ') }} DH</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">{{ __('client_portal.total_paid') }}</span>
                        <span class="fw-semibold text-success">{{ number_format($totalPaye, 0, ',', ' ') }} DH</span>
                    </div>
                    <div class="d-flex justify-content-between pt-3">
                        <span class="fw-bold">{{ __('client_portal.balance') }}</span>
                        <span class="fw-bold text-danger fs-5">{{ number_format($solde, 0, ',', ' ') }} DH</span>
                    </div>
                </div>
            </div>

            <div class="alert alert-info small rounded-4 mb-0">
                🔒 {{ __('client_portal.privacy_note') }}
            </div>
        </div>
    </div>
</div>
@endsection