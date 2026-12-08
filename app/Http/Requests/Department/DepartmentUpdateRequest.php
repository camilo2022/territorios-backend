<?php

namespace App\Http\Requests\Department;

use App\Models\Department;
use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Editar: mismas reglas que crear (la unicidad ignora el registro editado). */
class DepartmentUpdateRequest extends FormRequest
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
        return ['departments.update'];
    }

    public function rules(): array
    {
        $country = $this->input('country_id', $this->route('id') ? Department::find($this->route('id'))?->country_id : null);

        return [
            'id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'country_id' => ['required', 'exists:countries,id'],
            'name' => ['required', 'string', 'max:100', Rule::unique('departments', 'name')->where('country_id', $country)->whereNull('deleted_at')->ignore($this->route('id'))],
        ];
    }

    public function attributes(): array
    {
        return ['id' => 'identificador', 'name' => 'Nombre', 'country_id' => 'País'];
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

    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
    }
}
