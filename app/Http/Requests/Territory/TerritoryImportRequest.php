<?php

namespace App\Http\Requests\Territory;

use App\Support\Scope;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

/** Importa un FeatureCollection (geojson.io, Google My Maps convertido a GeoJSON...). */
class TerritoryImportRequest extends FormRequest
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
        return ['territories.import'];
    }

    public function rules(): array
    {
        return ['geojson' => ['required'], 'neighborhood_id' => ['required', Scope::exists('neighborhoods')]];
    }

    public function after(): array
    {
        return [function (\Illuminate\Validation\Validator $validator) {
            $collection = is_string($this->input('geojson')) ? json_decode($this->input('geojson'), true) : $this->input('geojson');
            if (! is_array($collection) || ($collection['type'] ?? null) !== 'FeatureCollection' || ! is_array($collection['features'] ?? null)) {
                $validator->errors()->add('geojson', 'El archivo debe ser un GeoJSON de tipo FeatureCollection.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['geojson' => 'GeoJSON', 'neighborhood_id' => 'Barrio'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'exists' => 'El valor escogido en :attribute no existe o no está disponible para tu congregación.',
            'array' => 'El campo :attribute debe ser una lista.',
        ];
    }
}
