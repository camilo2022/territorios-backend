<?php

namespace App\Http\Requests\Setting;

use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

class SettingUpdateRequest extends FormRequest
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
        return ['settings.update'];
    }

    public function rules(): array
    {
        return [
            'partial_block_weight' => ['sometimes', 'numeric', 'between:0,1'],
            'stale_days' => ['sometimes', 'integer', 'between:1,3650'],
            'warn_recent_days' => ['sometimes', 'integer', 'between:0,365'],
        ];
    }

    public function attributes(): array
    {
        return [
            'partial_block_weight' => 'Valor de una manzana parcial', 'stale_days' => 'Días para considerar "hace tiempo"', 'warn_recent_days' => 'Días para advertir',
        ];
    }

    public function messages(): array
    {
        return [
            'array' => 'El campo :attribute debe ser una lista.',
            'date' => 'El campo :attribute debe ser una fecha.',
        ];
    }
}
