<?php

namespace App\Http\Requests\Role;

use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Editar: mismas reglas que crear (la unicidad ignora el registro editado). */
class RoleUpdateRequest extends FormRequest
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
        return ['authorization.roles.update'];
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'name' => ['required', 'string', 'alpha_dash:ascii', 'max:60', Rule::unique('roles', 'name')->where('guard_name', 'api')->ignore($this->route('id'))],
            'title' => ['required', 'string', 'max:100', Rule::unique('roles', 'title')->ignore($this->route('id'))],
            'description' => ['required', 'string', 'max:65000'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ];
    }

    public function attributes(): array
    {
        return ['id' => 'identificador', 'name' => 'Nombre', 'title' => 'Título', 'description' => 'Descripción', 'permission_ids' => 'Permisos'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'unique' => 'Ya existe un registro con ese :attribute.',
            'array' => 'El campo :attribute debe ser una lista.',
            'max.array' => 'El campo :attribute admite máximo :max elementos.',
            'max.string' => 'El campo :attribute admite máximo :max caracteres.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }
}
