@php
    $isEdit = $asset !== null;
    $action = $isEdit ? route('equipements.update', $asset) : route('equipements.store');
@endphp

<form method="POST" action="{{ $action }}" class="card p-3">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">{{ __('messages.code') }}</label>
            <input name="inventory_code" class="form-control"
                   value="{{ old('inventory_code', $asset->inventory_code ?? '') }}"
                   {{ $isEdit ? 'readonly' : 'required' }}>
        </div>
        <div class="col-md-4">
            <label class="form-label">{{ __('messages.categorie') }}</label>
            <input name="category" class="form-control"
                   value="{{ old('category', $asset->category ?? '') }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">{{ __('messages.designation') }}</label>
            <input name="designation" class="form-control"
                   value="{{ old('designation', $asset->designation ?? '') }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">{{ __('messages.emplacement') }}</label>
            <input name="location" class="form-control"
                   value="{{ old('location', $asset->location ?? '') }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">{{ __('messages.affectation') }}</label>
            <select name="assigned_to_id" class="form-select">
                <option value="">— {{ __('messages.non_affecte') }} —</option>
                @foreach(\App\Models\User::orderBy('name')->get() as $u)
                    <option value="{{ $u->id }}"
                        @selected(old('assigned_to_id', $asset->assigned_to_id ?? null) == $u->id)>
                        {{ $u->name }}
                    </option>
                @endforeach
            </select>
        </div>
    
        <div class="col-md-4">
            <label class="form-label">{{ __('messages.date_acquisition') }}</label>
            <input type="date" name="acquisition_date" class="form-control"
                   value="{{ old('acquisition_date', $asset?->acquisition_date?->format('Y-m-d') ?? '') }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">{{ __('messages.cout') }} (DH)</label>
            <input type="number" step="0.01" name="cost" class="form-control"
                   value="{{ old('cost', $asset->cost ?? '') }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">{{ __('messages.etat') }}</label>
            <select name="state" class="form-select" required>
                @foreach(['disponible','en_panne','en_reparation','reforme'] as $s)
                    <option value="{{ $s }}" @selected(($asset->state ?? 'disponible') === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="mt-3">
        <button class="btn btn-danger">{{ __('messages.enregistrer') }}</button>
        <a href="{{ route('equipements.index') }}" class="btn btn-outline-secondary">{{ __('messages.annuler') }}</a>
    </div>
</form>