<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ParticipationRequest extends FormRequest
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
        return $this->user()->can('update', $this->route('dossier'));
    }

    public function rules(): array
    {
        $participation = $this->route('participation');

        return [
            'client_id' => ['required', Rule::exists('clients', 'id')->where(fn ($query) => $query->where('is_active', true)->when($participation, fn ($query) => $query->orWhere('id', $participation->client_id))), Rule::unique('participations')->where('dossier_id', $this->route('dossier')->id)->ignore($participation?->id)],
            'qualite' => ['required', 'string', 'max:255'], 'montant_du' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ];
    }
}
