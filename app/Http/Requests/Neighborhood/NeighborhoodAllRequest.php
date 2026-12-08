<?php

namespace App\Http\Requests\Neighborhood;

use App\Services\PermissionService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/** Listar barrio (búsqueda, orden, paginación e inactivos). */
class NeighborhoodAllRequest extends FormRequest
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
        return ['neighborhoods.all', 'territories.store', 'congregations.update'];
    }

    public function rules(): array
    {
        return [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'search' => ['nullable', 'string'],
            'column' => ['nullable', 'string'],
            'dir' => ['nullable', 'in:asc,desc'],
            'city_id' => ['nullable', 'integer'],
            'congregation_id' => ['nullable', 'integer'],
            'unassigned' => ['nullable', 'boolean'],
            'with_geometry' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'per_page' => 'Registros por pagina',
            'search' => 'Filtro de busqueda',
            'column' => 'Columna a ordenar',
            'dir' => 'Sentido del orden',
            'city_id' => 'city_id',
            'congregation_id' => 'congregation_id',
            'unassigned' => 'unassigned',
            'with_geometry' => 'with_geometry',
        ];
    }
}
