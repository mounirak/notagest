@php
    $decisions = [
        'reparation'    => 'Réparation',
        'remplacement'  => 'Remplacement',
        'rebut'         => 'Mise au rebut',
    ];
@endphp

{{-- Tableau des incidents --}}
<div class="card mb-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ __('messages.incident') }}</th>
                    <th>{{ __('messages.bien') }}</th>
                    <th>{{ __('messages.declare_le') }}</th>
                    <th>{{ __('messages.par') }}</th>
                    <th>{{ __('messages.decision') }}</th>
                    <th>{{ __('messages.etat') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse($incidentsAll as $inc)
                @php
                    $inter = $inc->interventions->first();
                    $decLabel = $inter ? ($decisions[$inter->decision] ?? $inter->decision) : __('messages.en_attente');
                    $stateBadge = match(true) {
                        $inc->status === 'ouvert' => ['bg-danger-subtle text-danger', __('messages.ouvert')],
                        $inc->asset->state === 'reforme' => ['bg-secondary-subtle text-secondary', __('messages.reforme')],
                        default => ['bg-success-subtle text-success', __('messages.cloture')],
                    };
                @endphp
                <tr>
                    <td><strong>{{ $inc->reference }}</strong></td>
                    <td>{{ $inc->asset->designation }} · {{ $inc->asset->inventory_code }}</td>
                    <td>{{ $inc->incident_date->format('d/m/Y') }}</td>
                    <td>{{ $inc->reporter->name }}</td>
                    <td>{{ $decLabel }}</td>
                    <td><span class="badge {{ $stateBadge[0] }}">{{ $stateBadge[1] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ __('messages.aucun_incident') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Détail du premier incident clôturé avec timeline --}}
@php
    $closed = $incidentsAll->first(fn($i) => $i->status === 'clos' && $i->interventions->first()?->isClosed());
@endphp

<div class="row g-3">
    <div class="col-md-7">
        <div class="card p-3">
            @if($closed)
                @php $inter = $closed->interventions->first(); @endphp
                <div class="d-flex justify-content-between mb-3">
                    <h5 class="mb-0">Suivi — {{ $closed->reference }} · {{ $closed->asset->designation }}</h5>
                    <span class="badge bg-success-subtle text-success">{{ __('messages.cloture') }}</span>
                </div>
                <ul class="list-unstyled">
                    <li class="mb-3 d-flex gap-2">
                        <span class="text-success">✅</span>
                        <div>
                            <strong>{{ __('messages.incident_declare') }}</strong><br>
                            <small class="text-muted">{{ $closed->incident_date->format('d/m/Y') }} · {{ $closed->reporter->name }}</small>
                        </div>
                    </li>
                    <li class="mb-3 d-flex gap-2">
                        <span class="text-success">✅</span>
                        <div>
                            <strong>{{ $inter->decision === 'reparation' ? __('messages.reparation_decidee') : ucfirst($inter->decision) }}</strong><br>
                            <small class="text-muted">
                                {{ $inter->start_date?->format('d/m/Y') ?? '—' }}
                                @if($inter->provider) · {{ $inter->provider }} @endif
                            </small>
                        </div>
                    </li>
                    <li class="mb-3 d-flex gap-2">
                        <span class="text-success">✅</span>
                        <div>
                            <strong>{{ __('messages.intervention_terminee') }}</strong><br>
                            <small class="text-muted">
                                {{ $inter->end_date?->format('d/m/Y') ?? '—' }}
                                @if($inter->real_cost) · coût réel {{ number_format($inter->real_cost, 0, ',', ' ') }} DH @endif
                            </small>
                        </div>
                    </li>
                    <li class="d-flex gap-2">
                        <span class="text-success">✅</span>
                        <div>
                            <strong>{{ __('messages.controle_effectue') }}</strong><br>
                            <small class="text-muted">{{ $inter->closed_at->format('d/m/Y') }} · bien de nouveau disponible</small>
                        </div>
                    </li>
                </ul>
            @else
                <p class="text-muted text-center my-4">{{ __('messages.aucun_suivi') }}</p>
            @endif
        </div>
    </div>

    <div class="col-md-5">
        {{-- Carte Remplacement --}}
        @php
            $replaced = $incidentsAll->first(fn($i) => $i->interventions->first()?->decision === 'remplacement');
        @endphp
        @if($replaced)
            @php $inter = $replaced->interventions->first(); @endphp
            <div class="card p-3 mb-3">
                <h5 class="mb-2">{{ __('messages.remplacement') }}</h5>
                <div class="mb-2">
                    <span class="badge bg-secondary-subtle text-secondary">{{ $replaced->asset->inventory_code }}</span>
                    →
                    <span class="badge bg-success-subtle text-success">{{ $replaced->asset->replacedBy?->inventory_code ?? 'INV-?' }}</span>
                </div>
                <small class="text-muted">
                    Le nouveau bien reçoit un code lié à l'ancien. Un bien en panne, en réparation ou réformé ne peut pas être réaffecté.
                </small>
            </div>
        @endif

        {{-- Interventions clôturées du mois --}}
        @php
            $closedThisMonth = $interventions
                ->filter(fn($i) => $i->isClosed() && $i->closed_at->isCurrentMonth());
            $totalCost = $closedThisMonth->sum('real_cost');
        @endphp
        <div class="card p-3">
            <div class="d-flex justify-content-between">
                <strong>Interventions clôturées ce mois</strong>
                <strong class="text-danger">{{ number_format($totalCost, 0, ',', ' ') }} DH</strong>
            </div>
            <small class="text-muted">Comptées dans le tableau de bord du mois de clôture.</small>
        </div>
    </div>
</div>