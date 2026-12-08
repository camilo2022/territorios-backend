<?php

namespace App\Http\Requests\Setting;

use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Listar los parámetros generales. */
class SettingAllRequest extends FormRequest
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
        return ['settings.all'];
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
