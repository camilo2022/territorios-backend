<?php

namespace App\Http\Requests\User;

use App\Support\Congregations;
use App\Support\Scope;
use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Editar un usuario (la contraseña es opcional). */
class UserUpdateRequest extends FormRequest
{
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Error de validación.',
            'attributes' => $this->attributes(),
            'errors' => $validator->errors()
        ], 422));
    }

    public function authorize(): bool
    {
        return app(PermissionService::class)->authorize($this->user(), $this->permissions());
    }

    public function permissions(): array
    {
        return ['users.update'];
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'id' => ['required', 'integer', Rule::exists('users', 'id')],
            'congregation_ids' => [Congregations::ids() ? 'required' : 'nullable', 'array'],
            'congregation_ids.*' => ['integer', Scope::exists('congregations')->whereNull('deleted_at')],
            'person_id' => ['required', 'integer', Rule::exists('people', 'id')->whereNull('deleted_at'), Rule::unique('users', 'person_id')->whereNull('deleted_at')->ignore($id)],
            'username' => ['required', 'string', 'alpha_dash:ascii', 'min:3', 'max:50', Rule::unique('users', 'username')->ignore($id)],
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
        return ['id' => 'identificador', 'person_id' => 'persona', 'username' => 'usuario', 'congregation_ids' => 'congregaciones', 'password' => 'contraseña', 'role_ids' => 'roles', 'permission_ids' => 'permisos'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'unique' => 'Ya existe un registro con ese :attribute.',
            'array' => 'El campo :attribute debe ser una lista.',
            'max.array' => 'El campo :attribute admite máximo :max elementos.',
            'min.array' => 'El campo :attribute necesita al menos :min elemento(s).',
            'max.string' => 'El campo :attribute admite máximo :max caracteres.',
            'congregation_ids.required' => 'Asocia el usuario al menos a una de tus congregaciones.',
            'congregation_ids.*.exists' => 'Una de las congregaciones no existe o no es tuya.',
            'username.unique' => 'Ese usuario ya está en uso.',
            'person_id.unique' => 'Esa persona ya tiene un usuario.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }
}
