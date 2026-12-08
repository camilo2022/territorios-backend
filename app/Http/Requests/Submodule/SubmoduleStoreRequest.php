<?php

namespace App\Http\Requests\Submodule;

use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

class SubmoduleStoreRequest extends FormRequest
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
        return ['navegation.submodules.store'];
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('submodules', 'name')->ignore($this->route('id'))],
            'url' => ['required', 'string', 'max:120', Rule::unique('submodules', 'url')->ignore($this->route('id'))],
            'icon' => ['required', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'module_id' => ['required', 'exists:modules,id'],
            'permission_id' => ['required', 'exists:permissions,id', Rule::unique('submodules', 'permission_id')->ignore($this->route('id'))],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'Nombre', 'url' => 'Ruta', 'icon' => 'Ícono', 'module_id' => 'Módulo', 'permission_id' => 'Permiso', 'sort_order' => 'Orden'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'unique' => 'Ya existe un registro con ese :attribute.',
            'array' => 'El campo :attribute debe ser una lista.',
            'max.string' => 'El campo :attribute admite máximo :max caracteres.',
        ];
    }
}
