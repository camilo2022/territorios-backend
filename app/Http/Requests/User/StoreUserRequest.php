<?php

namespace App\Http\Requests\User;

use App\Http\Requests\ApiRequest;
use App\Support\Congregations;
use App\Support\Scope;
use Illuminate\Validation\Rule;

/**
 * Usuario: datos, roles, permisos directos y congregaciones asociadas (una o varias). Sin congregaciones = administración
 * global, que solo la puede crear otro administrador global; un usuario de congregación solo asocia a las suyas.
 */
class StoreUserRequest extends ApiRequest
{
    public function rules(): array
    {
        $id = $this->recordId();

        return [
            'congregation_ids' => [Congregations::ids() ? 'required' : 'nullable', 'array'],
            'congregation_ids.*' => ['integer', Scope::exists('congregations')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'alpha_dash:ascii', 'min:3', 'max:50', Rule::unique('users', 'username')->ignore($id)],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
            'active' => ['sometimes', 'boolean'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'username' => 'usuario', 'email' => 'correo', 'phone' => 'teléfono', 'congregation_ids' => 'congregaciones', 'password' => 'contraseña', 'role_ids' => 'roles', 'permission_ids' => 'permisos'];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'congregation_ids.required' => 'Asocia el usuario al menos a una de tus congregaciones.',
            'congregation_ids.*.exists' => 'Una de las congregaciones no existe o no es tuya.',
            'username.unique' => 'Ese usuario ya está en uso.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ];
    }
}
