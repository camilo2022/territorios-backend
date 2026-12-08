<?php

namespace App\Http\Requests\Neighborhood;

use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Manzanas reales desde OpenStreetMap (vista previa o importación). */
class NeighborhoodOsmBlocksRequest extends FormRequest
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
        return ['blocks.store'];
    }

    public function rules(): array
    {
        return [
            'bbox' => ['nullable', 'array', 'size:4'], 'bbox.*' => ['numeric'],
            'preview' => ['nullable', 'boolean'],
            'refs' => ['nullable', 'array', 'max:2000'], 'refs.*' => ['string', 'max:32'],
            'inset' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'include_service' => ['nullable', 'boolean'],
            'prefix' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
        ];
    }

    public function attributes(): array
    {
        return ['bbox' => 'Área', 'refs' => 'Manzanas', 'inset' => 'Separación', 'prefix' => 'Prefijo'];
    }

    public function messages(): array
    {
        return [
            'array' => 'El campo :attribute debe ser una lista.',
            'max.array' => 'El campo :attribute admite máximo :max elementos.',
            'min.array' => 'El campo :attribute necesita al menos :min elemento(s).',
            'max.string' => 'El campo :attribute admite máximo :max caracteres.',
            'regex' => 'El formato de :attribute no es válido.',
        ];
    }
}
