<?php

namespace App\Http\Requests\Neighborhood;

use App\Models\Neighborhood;
use App\Rules\GeoJson;
use App\Rules\HexColor;
use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

class NeighborhoodStoreRequest extends FormRequest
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
        return ['neighborhoods.store'];
    }

    public function rules(): array
    {
        $city = $this->input('city_id', $this->route('id') ? Neighborhood::find($this->route('id'))?->city_id : null);

        return [
            'city_id' => ['required', 'exists:cities,id'],
            'name' => ['required', 'string', 'max:150', Rule::unique('neighborhoods', 'name')->where('city_id', $city)->whereNull('deleted_at')->ignore($this->route('id'))],
            'color' => ['nullable', new HexColor],
            'geometry' => ['nullable', new GeoJson(['Polygon', 'MultiPolygon'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'Nombre', 'city_id' => 'Ciudad', 'color' => 'Color', 'geometry' => 'Contorno', 'notes' => 'Notas'];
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
