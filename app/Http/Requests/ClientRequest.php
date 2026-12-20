<?php

namespace App\Http\Requests;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
{
    public function messages(): array
    {
        return [
            'required' => __('clients_ui.validation_required'),
            'required_if' => __('clients_ui.validation_required'),
            'unique' => __('clients_ui.validation_unique'),
            'email' => __('clients_ui.validation_email'),
            'string' => __('clients_ui.validation_string'),
            'max' => __('clients_ui.validation_max'),
            'exists' => __('clients_ui.validation_exists'),
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => __('clients_ui.type'), 'nom' => __('clients_ui.last_name'),
            'prenom' => __('clients_ui.first_name'), 'cin' => __('clients_ui.cin'),
            'raison_sociale' => __('clients_ui.company_name'), 'ice' => __('clients_ui.ice'),
            'representant' => __('clients_ui.representative'), 'telephone' => __('clients_ui.phone'),
            'email' => __('clients_ui.email'), 'adresse' => __('clients_ui.address'),
        ];
    }

    public function authorize(): bool
    {
        return $this->user()->can($this->route('client') ? 'update' : 'create', $this->route('client') ?? Client::class);
    }

    public function rules(): array
    {
        $id = $this->route('client')?->id;

        return [
            'type' => ['required', Rule::in(['physique', 'morale'])],
            'nom' => ['exclude_unless:type,physique', 'nullable', 'required_if:type,physique', 'string', 'max:255'], 'prenom' => ['exclude_unless:type,physique', 'nullable', 'required_if:type,physique', 'string', 'max:255'],
            'cin' => ['exclude_unless:type,physique', 'nullable', 'required_if:type,physique', 'string', 'max:255', Rule::unique('clients')->ignore($id)],
            'raison_sociale' => ['exclude_unless:type,morale', 'nullable', 'required_if:type,morale', 'string', 'max:255'], 'ice' => ['exclude_unless:type,morale', 'nullable', 'required_if:type,morale', 'string', 'max:255', Rule::unique('clients')->ignore($id)],
            'representant' => ['exclude_unless:type,morale', 'nullable', 'required_if:type,morale', 'string', 'max:255'], 'telephone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'], 'adresse' => ['nullable', 'string'],
            'user_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->whereExists(fn ($roles) => $roles->selectRaw('1')->from('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->whereColumn('model_has_roles.model_id', 'users.id')->where('model_has_roles.model_type', User::class)->where('roles.name', 'client')->where('roles.guard_name', 'web'))), Rule::unique('clients')->ignore($id)],
        ];
    }
}
