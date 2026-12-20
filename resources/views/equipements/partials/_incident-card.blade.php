@php $inc = $incidentsOuverts->first(); @endphp

<div class="card p-3 h-100">
    @if($inc)
        <div class="d-flex justify-content-between mb-2">
            <h5 class="mb-0">Incident {{ $inc->reference }}</h5>
            <span class="badge bg-danger-subtle text-danger">{{ __('messages.ouvert') }}</span>
        </div>

        <div class="d-flex gap-3 mb-2">
            <div class="border rounded p-2 text-center" style="width:120px; min-height:80px;">
                @if($inc->photo_path)
                    <img src="{{ route('incidents.photo', $inc) }}" class="img-fluid rounded" alt="photo">
                @else
                    <div class="text-muted small">{{ __('messages.photo_jointe') }}</div>
                @endif
            </div>
            <div>
                <strong>{{ $inc->asset->designation }} · {{ $inc->asset->inventory_code }}</strong>
                <p class="mb-1 small">{{ $inc->description }}</p>
                <small class="text-muted">
                    {{ __('messages.declare_par') }} {{ $inc->reporter->name }}
                    {{ __('messages.le') }} {{ $inc->incident_date->format('d/m/Y') }}
                </small>
            </div>
        </div>

        <hr>
        <div class="mb-2 fw-semibold">{{ __('messages.decision_notaire') }}</div>

        @role('notaire')
            <form method="POST" action="{{ route('incidents.decide', $inc) }}" class="d-flex gap-2">
                @csrf
                <button name="decision" value="reparation" class="btn btn-danger btn-sm">
                    {{ __('messages.reparation') }}
                </button>
                <button name="decision" value="remplacement" class="btn btn-outline-secondary btn-sm">
                    {{ __('messages.remplacement') }}
                </button>
                <button name="decision" value="rebut" class="btn btn-outline-danger btn-sm">
                    {{ __('messages.mise_au_rebut') }}
                </button>
            </form>
        @else
            <p class="text-muted small mb-0">{{ __('messages.en_attente_decision_notaire') }}</p>
        @endrole
    @else
        <p class="text-muted text-center my-4">{{ __('messages.aucun_incident_ouvert') }}</p>
    @endif
</div>