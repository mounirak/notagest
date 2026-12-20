<div class="card p-3 h-100">
    <h5 class="mb-3">{{ __('messages.suivi_interventions') }}</h5>

    @forelse($interventions as $i)
        <div class="mb-3 pb-2 border-bottom">
            <div class="d-flex justify-content-between">
                <strong>{{ $i->incident->asset->inventory_code }} · {{ $i->incident->asset->designation }}</strong>
                <span class="badge {{ $i->isClosed() ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }}">
                    {{ $i->isClosed() ? __('messages.cloturee') : __('messages.ouvert') }}
                </span>
            </div>
            <small class="text-muted d-block">
                {{ ucfirst($i->decision) }}
                @if($i->provider) · {{ $i->provider }} @endif
            </small>

            @if($i->isClosed())
                <small class="text-muted">{{ __('messages.cloturee_le') }} {{ $i->closed_at->format('d/m/Y') }}</small>
                @if($i->real_cost)
                    <div class="fw-bold">{{ number_format($i->real_cost, 0, ',', ' ') }} DH</div>
                @endif
            @else
                <small class="text-muted">{{ __('messages.en_attente_decision') }}</small>
            @endif
        </div>
    @empty
        <p class="text-muted text-center">{{ __('messages.aucune_intervention') }}</p>
    @endforelse
</div>