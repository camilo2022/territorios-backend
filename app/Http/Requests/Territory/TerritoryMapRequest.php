<?php

namespace App\Http\Requests\Territory;

use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Mapa general: todos los territorios (filtro opcional de congregación). */
class TerritoryMapRequest extends FormRequest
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
        return ['territories.map'];
    }

    public function rules(): array
    {
        return ['congregation_id' => ['nullable', 'integer']];
    }

    public function attributes(): array
    {
        return ['congregation_id' => 'congregación'];
    }

    public function messages(): array
    {
        return [
            'array' => 'El campo :attribute debe ser una lista.',
        ];
    }
}
