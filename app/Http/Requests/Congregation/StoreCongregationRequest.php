<?php

namespace App\Http\Requests\Congregation;

use App\Http\Requests\ApiRequest;
use Illuminate\Validation\Rule;

/** Crear una congregación: nombre único y una ciudad válida (el departamento y el país salen de la ciudad). */
class StoreCongregationRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('congregations', 'name')->whereNull('deleted_at')->ignore($this->recordId())],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->whereNull('deleted_at')],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'city_id' => 'ciudad', 'user_ids' => 'usuarios'];
    }

    public function messages(): array
    {
        return parent::messages() + ['name.unique' => 'Ya existe una congregación con ese nombre.', 'city_id.exists' => 'La ciudad escogida no existe.'];
    }
}
