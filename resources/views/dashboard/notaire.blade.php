@extends('layouts.main')

@section('title', 'Tableau de bord')

@section('content')
<style>
    .dash-card { border: 0; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.07); background: #fff; }
    .dash-card-red { background: #7f1d1d; color: #fff; }
    .dash-card-gold { background: #fef3c7; }
    .kpi-value { font-size: 1.55rem; font-weight: 700; line-height: 1.1; }
    .small-muted { font-size: .8rem; color: #6b7280; }
    .progress-thin { height: 6px; border-radius: 4px; background: #e5e7eb; }
    .progress-thin .progress-bar { border-radius: 4px; }
    .section-title { font-size: .75rem; letter-spacing: .08em; text-transform: uppercase; color: #6b7280; font-weight: 700; }
    .statut-bar-info { background: #60a5fa !important; }
    .statut-bar-primary { background: #1e3a8a !important; }
    .statut-bar-danger { background: #b91c1c !important; }
    .statut-bar-secondary { background: #6b7280 !important; }
    .box-soft { background: #f9fafb; border-radius: 10px; padding: 14px 16px; }
    .activity-dot { width: 8px; height: 8px; border-radius: 50%; background: #b91c1c; margin-top: 6px; margin-right: 10px; flex-shrink: 0; }
</style>

<div class="container-fluid py-3">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <div class="small-muted mb-1">{{ now()->translatedFormat('l d F Y') }}</div>
            <h2 class="fw-bold mb-0">Bonjour {{ auth()->user()->name }}</h2>
        </div>

        <div class="d-flex align-items-center gap-2">
            <form method="GET" action="{{ url('/dashboard') }}">
                <select name="month" class="form-select form-select-sm" onchange="this.form.submit()">
                    @for($i = 0; $i < 12; $i++)
                        @php $m = now()->copy()->subMonths($i); @endphp
                        <option value="{{ $m->format('Y-m') }}" @selected($date->format('Y-m') === $m->format('Y-m'))>
                            {{ $m->translatedFormat('F Y') }}
                        </option>
                    @endfor
                </select>
            </form>
            <button class="btn btn-sm btn-outline-secondary">Exporter</button>
        </div>
    </div>

    {{-- À TRAITER AUJOURD'HUI --}}
    <div class="section-title mb-2">À traiter aujourd'hui</div>
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <a href="{{ url('/actes') }}" class="text-decoration-none">
                <div class="dash-card dash-card-red p-3 h-100">
                    <div class="small">Actes à valider</div>
                    <div class="kpi-value my-2">{{ $actesAValider }}</div>
                    <div class="small">Examiner →</div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="{{ url('/documents') }}" class="text-decoration-none text-reset">
                <div class="dash-card p-3 h-100">
                    <div class="small-muted">Pièces à vérifier</div>
                    <div class="kpi-value my-2">{{ $piecesAVerifier }}</div>
                    <div class="small text-danger">Contrôler →</div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="{{ url('/dossiers?statut=en_cours') }}" class="text-decoration-none text-reset">
                <div class="dash-card p-3 h-100">
                    <div class="small-muted">Prêts à signer</div>
                    <div class="kpi-value my-2">{{ $pretsASigner }}</div>
                    <div class="small text-danger">Planifier →</div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="{{ url('/paie') }}" class="text-decoration-none text-reset">
                <div class="dash-card dash-card-gold p-3 h-100">
                    <div class="small text-warning-emphasis">Paie à régler</div>
                    <div class="kpi-value my-2 text-dark">{{ number_format($paieARegler, 0, ',', ' ') }} DH</div>
                    <div class="small text-danger">Régler →</div>
                </div>
            </a>
        </div>
    </div>

    {{-- KPI LIGNE 2 --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="dash-card p-3 h-100">
                <div class="small-muted">Encaissements du mois</div>
                <div class="kpi-value my-2">{{ number_format($encaisseMois, 0, ',', ' ') }} DH</div>
                <div class="small {{ $evolutionEncaissement >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $evolutionEncaissement >= 0 ? '▲' : '▼' }} {{ abs($evolutionEncaissement) }}% vs mois précédent
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="dash-card p-3 h-100">
                <div class="small-muted">Soldes restant dus</div>
                <div class="kpi-value my-2">{{ number_format($soldeRestant, 0, ',', ' ') }} DH</div>
                <div class="small-muted">Sur {{ $dossiersAvecSolde }} dossiers</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="dash-card p-3 h-100">
                <div class="small-muted">Ouverts ce mois</div>
                <div class="kpi-value my-2">{{ $ouvertsMois }}</div>
                <div class="small {{ $evolutionOuverts >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $evolutionOuverts >= 0 ? '▲' : '▼' }} {{ abs($evolutionOuverts) }} vs mois précédent
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="dash-card p-3 h-100">
                <div class="small-muted">Biens indisponibles</div>
                <div class="kpi-value my-2">{{ $biensIndisponibles }}</div>
                <div class="small-muted">{{ $incidentsOuverts }} incidents ouverts</div>
            </div>
        </div>
    </div>

    {{-- MILIEU --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="dash-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="fw-bold">Dossiers proches de la signature</div>
                    <a href="{{ url('/dossiers') }}" class="small text-danger text-decoration-none">Voir tout</a>
                </div>

                @forelse($dossiersProches as $d)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-semibold">{{ $d['objet'] }}</div>
                                <div class="small-muted">{{ $d['reference'] }} · {{ $d['subtitle'] }}</div>
                            </div>
                            <div class="small fw-semibold">{{ $d['ok'] }}/{{ $d['total'] }} conditions</div>
                        </div>
                        <div class="progress progress-thin mt-2">
                            <div class="progress-bar {{ $d['color'] }}" style="width: {{ $d['pct'] }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="text-muted small">Aucun dossier en cours.</div>
                @endforelse
            </div>
        </div>

        <div class="col-lg-4">
            <div class="dash-card p-3 h-100">
                <div class="fw-bold mb-3">Activité récente</div>

                @forelse($activiteRecente as $act)
                    <div class="d-flex align-items-start mb-3">
                        <div class="activity-dot"></div>
                        <div>
                            <div class="small fw-semibold">{{ $act['text'] }}</div>
                            <div class="small-muted">{{ \Carbon\Carbon::parse($act['date'])->diffForHumans() }}</div>
                        </div>
                    </div>
                @empty
                    <div class="text-muted small">Aucune activité.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- BAS 2x2 --}}
    <div class="row g-3 mb-3">
        {{-- Dossiers par statut --}}
        <div class="col-lg-6">
            <div class="dash-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="fw-bold">Dossiers par statut</div>
                    <span class="badge bg-light text-dark">{{ $date->translatedFormat('F Y') }}</span>
                </div>

                @php
                    $statutConfig = [
                        'ouvert'   => ['label' => 'Ouvert',   'bar' => 'statut-bar-info'],
                        'en_cours' => ['label' => 'En cours', 'bar' => 'statut-bar-primary'],
                        'signe'    => ['label' => 'Signé',    'bar' => 'statut-bar-danger'],
                        'archive'  => ['label' => 'Archivé',  'bar' => 'statut-bar-secondary'],
                    ];
                    $maxStatut = max(1, (int) collect($statutConfig)->keys()->map(fn($k) => $dossiersParStatut[$k] ?? 0)->max());
                @endphp

                @foreach($statutConfig as $key => $cfg)
                    @php
                        $count = (int) ($dossiersParStatut[$key] ?? 0);
                        $w = round(($count / $maxStatut) * 100);
                    @endphp
                    <div class="d-flex align-items-center mb-3">
                        <div class="small-muted" style="width:80px">{{ $cfg['label'] }}</div>
                        <div class="flex-grow-1 mx-2">
                            <div class="progress progress-thin">
                                <div class="progress-bar {{ $cfg['bar'] }}" style="width: {{ $w }}%"></div>
                            </div>
                        </div>
                        <div class="fw-bold small">{{ $count }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Salaires --}}
        <div class="col-lg-6">
            <div class="dash-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="fw-bold">Salaires · {{ $date->translatedFormat('F Y') }}</div>
                    <span>🔒</span>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <div class="box-soft">
                            <div class="small-muted">Validés ou payés</div>
                            <div class="fw-bold mt-1">{{ number_format($salaires['valides_payes'], 0, ',', ' ') }} DH</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="box-soft">
                            <div class="small-muted">Payés</div>
                            <div class="fw-bold mt-1">{{ number_format($salaires['payes'], 0, ',', ' ') }} DH</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="box-soft">
                            <div class="small-muted">Reste à régler</div>
                            <div class="fw-bold mt-1 text-danger">{{ number_format($salaires['reste'], 0, ',', ' ') }} DH</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="box-soft">
                            <div class="small-muted">Brouillons</div>
                            <div class="fw-bold mt-1">{{ $salaires['brouillons'] }} fiche(s)</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Personnel --}}
        <div class="col-lg-6">
            <div class="dash-card p-3 h-100">
                <div class="fw-bold mb-3">Personnel</div>
                <div class="row g-2">
                    <div class="col-6">
                        <div class="box-soft">
                            <div class="small-muted">Effectif actif</div>
                            <div class="fw-bold mt-1">{{ $effectifActif }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="box-soft">
                            <div class="small-muted">Absents aujourd'hui</div>
                            <div class="fw-bold mt-1">{{ $absentsAujourdhui }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Équipements --}}
        <div class="col-lg-6">
            <div class="dash-card p-3 h-100">
                <div class="fw-bold mb-3">Équipements</div>
                <div class="row g-2">
                    <div class="col-6">
                        <div class="box-soft">
                            <div class="small-muted">Biens indisponibles</div>
                            <div class="fw-bold mt-1">{{ $biensIndisponibles }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="box-soft">
                            <div class="small-muted">Incidents ouverts</div>
                            <div class="fw-bold mt-1">{{ $incidentsOuverts }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="box-soft">
                            <div class="small-muted">Articles sous le seuil</div>
                            <div class="fw-bold mt-1">{{ $articlesSousSeuil }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="box-soft">
                            <div class="small-muted">Coût des interventions</div>
                            <div class="fw-bold mt-1">{{ number_format($coutInterventions, 0, ',', ' ') }} DH</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="small-muted mt-2">
        ⓘ Cliquez sur un indicateur pour ouvrir la liste filtrée qui explique son total.
    </div>
</div>
@endsection