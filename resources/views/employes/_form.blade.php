{{-- champs communs aux formulaires ajouter / modifier --}}
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">{{ __('messages.matricule') }} *</label>
        <input type="text" name="matricule" class="form-control" value="{{ old('matricule', $employe->matricule) }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('messages.nom') }} *</label>
        <input type="text" name="nom" class="form-control" value="{{ old('nom', $employe->nom) }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('messages.prenom') }} *</label>
        <input type="text" name="prenom" class="form-control" value="{{ old('prenom', $employe->prenom) }}" required>
    </div>

    <div class="col-md-4">
        <label class="form-label">{{ __('messages.telephone') }}</label>
        <input type="text" name="telephone" class="form-control" value="{{ old('telephone', $employe->telephone) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('messages.email') }}</label>
        <input type="email" name="email" class="form-control" value="{{ old('email', $employe->email) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('messages.poste') }} *</label>
        <input type="text" name="poste" class="form-control" value="{{ old('poste', $employe->poste) }}" required>
    </div>

    <div class="col-md-4">
        <label class="form-label">{{ __('messages.date_entree') }} *</label>
        <input type="date" name="date_entree" class="form-control" value="{{ old('date_entree', $employe->date_entree?->format('Y-m-d')) }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('messages.type_contrat') }} *</label>
        <select name="type_contrat" class="form-select" required>
            @foreach (['cdi', 'cdd', 'stage'] as $type)
                <option value="{{ $type }}" @selected(old('type_contrat', $employe->type_contrat) == $type)>{{ __('messages.contrat_' . $type) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('messages.compte_utilisateur') }}</label>
        <select name="user_id" class="form-select">
            <option value="">{{ __('messages.aucun_compte') }}</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected(old('user_id', $employe->user_id) == $user->id)>{{ $user->name }} ({{ $user->email }})</option>
            @endforeach
        </select>
    </div>
</div>
