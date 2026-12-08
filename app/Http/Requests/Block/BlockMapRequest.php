<?php

namespace App\Http\Requests\Block;

use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Mapa general por manzanas: filtros congregation_id, neighborhood_id, territory_id y bbox=S,W,N,E. */
class BlockMapRequest extends FormRequest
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
        return [
            'congregation_id' => ['nullable', 'integer'],
            'neighborhood_id' => ['nullable', 'integer'],
            'territory_id' => ['nullable', 'integer'],
            'bbox' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return ['congregation_id' => 'congregación', 'neighborhood_id' => 'barrio', 'territory_id' => 'territorio', 'bbox' => 'área'];
    }

    public function messages(): array
    {
        return [
            'array' => 'El campo :attribute debe ser una lista.',
        ];
    }
}
