<?php

namespace App\Http\Requests\Country;

use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Editar: mismas reglas que crear (la unicidad ignora el registro editado). */
class CountryUpdateRequest extends FormRequest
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
        return ['countries.update'];
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', Rule::exists('countries', 'id')],
            'name' => ['required', 'string', 'max:100', Rule::unique('countries', 'name')->ignore($this->route('id'))],
            'iso2' => ['nullable', 'string', 'size:2', 'alpha'],
        ];
    }

    public function attributes(): array
    {
        return ['id' => 'identificador', 'name' => 'Nombre', 'iso2' => 'Código ISO'];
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
