@extends('layouts.main')

@section('title', __('messages.tableau_de_bord'))

@section('content')
<style>
    .dash-card { border: 0; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,.07); background: #fff; }
    .kpi-value { font-size: 1.55rem; font-weight: 700; line-height: 1.1; }
    .small-muted { font-size: .8rem; color: #6b7280; }
    .section-title { font-size: .75rem; letter-spacing: .08em; text-transform: uppercase; color: #6b7280; font-weight: 700; }
    .item-row { border-bottom: 1px solid #f1f5f9; padding: 14px 0; }
    .item-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .icon-box {
        width: 36px; height: 36px; border-radius: 8px; background: #f3f4f6;
        display: flex; align-items: center; justify-content: center;
        color: #4b5563; flex-shrink: 0; margin-right: 12px;
    }
    .badge-soft-warning { background: #fef3c7; color: #92400e; }
    .badge-soft-success { background: #dcfce7; color: #166534; }
    .badge-soft-danger  { background: #fee2e2; color: #991b1b; }
</style>

@php
    $safeUrl = function (string $name, array $params = []) {
        return \Illuminate\Support\Facades\Route::has($name)
            ? route($name, $params)
            : '#';
    };
@endphp

<div class="container-fluid py-3">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">{{ __('messages.bonjour') }} {{ auth()->user()->name }}</h2>
            <div class="small-muted">{{ __('messages.vos_taches_du_jour') }}</div>
        </div>
        <a href="{{ $safeUrl('dossiers.create') }}" class="btn btn-danger">
            + {{ __('messages.nouveau_dossier') }}
        </a>
    </div>

    {{-- 4 Cartes Tâches du jour --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <a href="{{ $safeUrl('dossiers.index') }}" class="text-decoration-none text-reset">
                <div class="dash-card p-3 h-100">
                    <div class="small-muted">{{ __('messages.dossiers_a_completer') }}</div>
                    <div class="kpi-value my-2">{{ $dossiersACompleter }}</div>
                    <div class="small-muted">{{ __('messages.a_ce_jour') }}</div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="{{ $safeUrl('dossiers.index') }}" class="text-decoration-none text-reset">
                <div class="dash-card p-3 h-100">
                    <div class="small-muted">{{ __('messages.pieces_a_controler') }}</div>
                    <div class="kpi-value my-2">{{ $piecesAControlerCount }}</div>
                    <div class="small-muted">{{ __('messages.a_ce_jour') }}</div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="{{ $safeUrl('payments.index') }}" class="text-decoration-none text-reset">
                <div class="dash-card p-3 h-100">
                    <div class="small-muted">{{ __('messages.paiements_a_enregistrer') }}</div>
                    <div class="kpi-value my-2">{{ $paiementsAEnregistrerCount }}</div>
                    <div class="small-muted">{{ __('messages.a_ce_jour') }}</div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="{{ $safeUrl('equipements.index') }}" class="text-decoration-none text-reset">
                <div class="dash-card p-3 h-100">
                    <div class="small-muted">{{ __('messages.incidents_ouverts') }}</div>
                    <div class="kpi-value my-2">{{ $incidentsOuvertsCount }}</div>
                    <div class="small-muted">{{ __('messages.a_ce_jour') }}</div>
                </div>
            </a>
        </div>
    </div>

    {{-- Contenu principal --}}
    <div class="row g-3">

        {{-- COLONNE GAUCHE --}}
        <div class="col-lg-8 d-flex flex-column gap-3">

            {{-- Pièces à contrôler --}}
            <div class="dash-card p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="fw-bold">{{ __('messages.pieces_a_controler') }}</div>
                    <span class="badge badge-soft-warning">⏳ {{ $piecesAControlerCount }}</span>
                </div>

                @forelse($piecesAControlerList as $req)
                    @php
                        $participation = $req->participation;
                        $dossier   = $participation?->dossier;
                        $client    = $participation?->client;
                        $lastVersion = $req->versions->whereNull('reviewed_at')->sortByDesc('number')->first();
                        $when = $lastVersion?->created_at ?? $req->updated_at;
                    @endphp
                    <div class="item-row d-flex align-items-center">
                        <div class="icon-box">📄</div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ $req->title }}</div>
                            <div class="small-muted">
                                {{ $dossier?->reference ?? '—' }}
                                @if($client) · {{ $client->display_name }} @endif
                            </div>
                        </div>
                        <div class="small-muted me-3">
                            {{ $when ? $when->diffForHumans() : '—' }}
                        </div>
                        <a href="{{ url('/documents/' . $req->id) }}" class="btn btn-sm btn-outline-secondary">
                            {{ __('messages.controler') }}
                        </a>
                    </div>
                @empty
                    <div class="small-muted py-3">{{ __('messages.aucune_piece_a_controler') }}</div>
                @endforelse
            </div>

            {{-- Paiements à enregistrer --}}
            <div class="dash-card p-3">
                <div class="fw-bold mb-2">{{ __('messages.paiements_a_enregistrer') }}</div>

                @forelse($paiementsAEnregistrerList as $p)
                    @php
                        $reste = max(0, (float) $p->montant_du - (float) ($p->total_paye ?? 0));
                    @endphp
                    <div class="item-row d-flex align-items-center">
                        <div class="icon-box">💳</div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ $p->dossier?->reference ?? '—' }}</div>
                            <div class="small-muted">{{ $p->dossier?->objet ?? '' }}</div>
                        </div>
                        <div class="fw-semibold me-3">
                            {{ number_format($reste, 0, ',', ' ') }} DH
                        </div>
                        <a href="{{ $safeUrl('payments.create', ['participation_id' => $p->id]) }}"
                           class="btn btn-sm btn-outline-secondary">
                            {{ __('messages.saisir') }}
                        </a>
                    </div>
                @empty
                    <div class="small-muted py-3">{{ __('messages.aucun_paiement_a_saisir') }}</div>
                @endforelse
            </div>

        </div>

        {{-- COLONNE DROITE --}}
        <div class="col-lg-4 d-flex flex-column gap-3">

            {{-- Consommables --}}
            <div class="dash-card p-3">
                <div class="fw-bold mb-2">{{ __('messages.consommables') }}</div>

                @forelse($consommables as $c)
                    @php $sousSeuil = $c->stock <= $c->threshold; @endphp
                    <div class="item-row d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-semibold">{{ $c->name }}</div>
                            <div class="small-muted">
                                {{ $c->stock }} {{ $c->unit }} · {{ __('messages.seuil') }} {{ $c->threshold }}
                            </div>
                        </div>
                        @if($sousSeuil)
                            <span class="badge badge-soft-danger">⦸ {{ __('messages.sous_le_seuil') }}</span>
                        @else
                            <span class="badge badge-soft-success">✓ {{ __('messages.ok') }}</span>
                        @endif
                    </div>
                @empty
                    <div class="small-muted py-2">{{ __('messages.aucun_consommable') }}</div>
                @endforelse
            </div>

            {{-- Dernier incident ouvert --}}
            @if($dernierIncident)
                <div class="dash-card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-bold">{{ __('messages.incident') }} {{ $dernierIncident->reference }}</div>
                        <span class="badge badge-soft-danger">⦸ {{ __('messages.ouvert') }}</span>
                    </div>

                    <div class="fw-semibold mb-1">
                        {{ $dernierIncident->asset?->designation ?? __('messages.bien') }}
                        @if($dernierIncident->asset?->inventory_code)
                            · {{ $dernierIncident->asset->inventory_code }}
                        @endif
                    </div>

                    <div class="small-muted mb-2">
                        {{ $dernierIncident->description }}
                    </div>

                    <div class="small-muted">
                        {{ __('messages.declare_par') }} {{ $dernierIncident->reporter?->name ?? '—' }}
                        {{ __('messages.le') }} {{ ($dernierIncident->incident_date ?? $dernierIncident->created_at)?->format('d/m/Y') }}
                    </div>
                </div>
            @else
                <div class="dash-card p-3">
                    <div class="fw-bold mb-2">{{ __('messages.incidents') }}</div>
                    <div class="small-muted">{{ __('messages.aucun_incident_ouvert') }}</div>
                </div>
            @endif

        </div>

    </div>
</div>
@endsection