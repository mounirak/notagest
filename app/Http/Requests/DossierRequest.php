<?php

namespace App\Http\Requests;

use App\Models\Dossier;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DossierRequest extends FormRequest
{
    public function messages(): array
    {
        return [
            'required' => __('dossiers_ui.required'), 'unique' => __('dossiers_ui.unique'),
            'exists' => __('dossiers_ui.exists'), 'distinct' => __('dossiers_ui.distinct'),
            'in' => __('dossiers_ui.invalid'), 'string' => __('dossiers_ui.invalid'),
            'array' => __('dossiers_ui.invalid'), 'numeric' => __('dossiers_ui.numeric'),
            'min' => __('dossiers_ui.min'), 'max' => __('dossiers_ui.max'), 'date' => __('dossiers_ui.date_invalid'),
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => __('dossiers_ui.type'), 'objet' => __('dossiers_ui.subject'),
            'notaire_id' => __('dossiers_ui.responsible'), 'ouvert_le' => __('dossiers_ui.opened'),
            'statut' => __('dossiers_ui.status'), 'participations' => __('dossiers_ui.parties'),
            'participations.*.client_id' => __('dossiers_ui.client'), 'client_id' => __('dossiers_ui.client'),
            'participations.*.qualite' => __('dossiers_ui.role'), 'qualite' => __('dossiers_ui.role'),
            'participations.*.montant_du' => __('dossiers_ui.amount'), 'montant_du' => __('dossiers_ui.amount'),
        ];
    }

    public function authorize(): bool
    {
        return $this->user()->can($this->route('dossier') ? 'update' : 'create', $this->route('dossier') ?? Dossier::class);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Dossier::TYPES)], 'objet' => ['required', 'string', 'max:255'], 'ouvert_le' => ['required', 'date'],
            'notaire_id' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('is_active', true)->whereExists(fn ($q) => $q->selectRaw('1')->from('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->whereColumn('model_has_roles.model_id', 'users.id')->where('model_has_roles.model_type', User::class)->where('roles.name', 'notaire')))],
            'statut' => ['sometimes', Rule::in(['ouvert', 'en_cours'])],
            'participations' => [$this->isMethod('post') ? 'required' : 'sometimes', 'array', 'min:1'],
            'participations.*.client_id' => ['required', 'distinct', Rule::exists('clients', 'id')->where('is_active', true)],
            'participations.*.qualite' => ['required', 'string', 'max:255'], 'participations.*.montant_du' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ];
    }
}
