@php
    $states = function($c) {
        if ($c->isUnderThreshold()) return ['bg-danger-subtle text-danger', 'Sous le seuil'];
        if ($c->isAtThreshold())    return ['bg-warning-subtle text-warning','Au seuil'];
        return ['bg-success-subtle text-success','OK'];
    };
@endphp

<div class="card mb-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ __('messages.article') }}</th>
                    <th>{{ __('messages.code') }}</th>
                    <th>{{ __('messages.stock') }}</th>
                    <th>{{ __('messages.seuil') }}</th>
                    <th>{{ __('messages.dernier_mouvement') }}</th>
                    <th>{{ __('messages.etat') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse($consommables as $c)
                @php [$cls, $label] = $states($c); @endphp
                @php $last = $c->lastMovement(); @endphp
                <tr>
                    <td><strong>{{ $c->name }}</strong></td>
                    <td>{{ $c->code }}</td>
                    <td>{{ $c->stock }}</td>
                    <td>{{ $c->threshold }}</td>
                    <td>
                        @if($last)
                            {{ $last->type === 'entree' ? __('messages.entree') : __('messages.sortie') }}
                            {{ $last->type === 'entree' ? '+' : '-' }}{{ $last->quantity }} ·
                            {{ $last->moved_at->format('d/m') }}
                        @else
                            —
                        @endif
                    </td>
                    <td><span class="badge {{ $cls }}">{{ $label }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ __('messages.aucun_article') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-7">
        <div class="card p-3">
            <h5 class="mb-3">{{ __('messages.mouvement_stock') }}</h5>
            <form method="POST" id="formMouvement" action="{{ route('consommables.movement', $consommables->first() ?? 0) }}">
                @csrf

                {{-- Toggle Entrée / Sortie --}}
                <div class="d-flex gap-2 mb-3">
                    <button type="button" class="btn btn-outline-secondary flex-fill" data-type="entree">
                        {{ __('messages.entree') }}
                    </button>
                    <button type="button" class="btn btn-outline-danger flex-fill active" data-type="sortie">
                        ✓ {{ __('messages.sortie') }}
                    </button>
                </div>
                <input type="hidden" name="type" id="inputType" value="sortie">

                <div class="row g-2 mb-2">
                    <div class="col-md-5">
                        <label class="form-label">{{ __('messages.article') }}</label>
                        <select id="selectConsommable" class="form-select">
                            @foreach($consommables as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">{{ __('messages.quantite') }}</label>
                        <input type="number" name="quantity" id="inputQty" class="form-control" min="1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('messages.date') }}</label>
                        <input type="date" name="moved_at" class="form-control"
                               value="{{ now()->toDateString() }}" required>
                    </div>
                </div>

                @if($errors->has('quantity'))
                    <div class="alert alert-danger py-2">
                        ⚠ {{ $errors->first('quantity') }}
                    </div>
                @endif

                <div class="text-end">
                    <button class="btn btn-danger">{{ __('messages.enregistrer_mouvement') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card p-3">
            <div class="d-flex justify-content-between mb-2">
                <h5 class="mb-0">{{ __('messages.alertes_stock') }}</h5>
                <span>🔔</span>
            </div>
            @php $alertes = $consommables->filter(fn($c) => $c->stock <= $c->threshold); @endphp
            @forelse($alertes as $c)
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span>{{ $c->name }}</span>
                    <strong class="text-danger">{{ $c->stock }} / seuil {{ $c->threshold }}</strong>
                </div>
            @empty
                <p class="text-muted small mb-0">{{ __('messages.aucune_alerte') }}</p>
            @endforelse
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('#formMouvement [data-type]');
    const inputType = document.getElementById('inputType');
    buttons.forEach(btn => btn.addEventListener('click', () => {
        buttons.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        inputType.value = btn.dataset.type;
    }));

    // L'action du formulaire change selon l'article sélectionné
    const select = document.getElementById('selectConsommable');
    const form = document.getElementById('formMouvement');
    if (select) {
        const updateAction = () => {
            const id = select.value;
            form.action = "{{ url('consommables') }}/" + id + "/movement";
        };
        select.addEventListener('change', updateAction);
        updateAction();
    }
});
</script>