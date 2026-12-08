<?php

namespace App\Http\Requests\Permission;

use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Editar: mismas reglas que crear (la unicidad ignora el registro editado). */
class PermissionUpdateRequest extends FormRequest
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
        return ['authorization.permissions.update'];
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', Rule::exists('permissions', 'id')],
            'name' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_.]+$/', Rule::unique('permissions', 'name')->where('guard_name', 'api')->ignore($this->route('id'))],
            'title' => ['required', 'string', 'max:150', Rule::unique('permissions', 'title')->ignore($this->route('id'))],
            'description' => ['required', 'string', 'max:65000'],
        ];
    }

    public function attributes(): array
    {
        return ['id' => 'identificador', 'name' => 'Nombre', 'title' => 'Título', 'description' => 'Descripción'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'unique' => 'Ya existe un registro con ese :attribute.',
            'array' => 'El campo :attribute debe ser una lista.',
            'max.string' => 'El campo :attribute admite máximo :max caracteres.',
            'regex' => 'El formato de :attribute no es válido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }
}
