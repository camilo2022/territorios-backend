<?php

namespace App\Http\Requests\Outing;

use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Territorios con más tiempo sin trabajar, para sugerir a dónde ir (sin parámetros). */
class OutingSuggestionsRequest extends FormRequest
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
        return ['outings.store'];
    }

    public function rules(): array
    {
        return [];
    }

    public function messages(): array
    {
        return [
            'array' => 'El campo :attribute debe ser una lista.',
        ];
    }
}
