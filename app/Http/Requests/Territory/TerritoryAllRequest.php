<?php

namespace App\Http\Requests\Territory;

use App\Services\PermissionService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/** Listar territorio (búsqueda, orden, paginación e inactivos). */
class TerritoryAllRequest extends FormRequest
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
        return ['territories.all', 'outings.store', 'outings.update'];
    }

    public function rules(): array
    {
        return [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'search' => ['nullable', 'string'],
            'column' => ['nullable', 'string'],
            'dir' => ['nullable', 'in:asc,desc'],
            'congregation_id' => ['nullable', 'integer'],
            'neighborhood_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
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
            'congregation_id' => 'congregation_id',
            'neighborhood_id' => 'neighborhood_id',
            'status' => 'status',
            'with_geometry' => 'with_geometry',
        ];
    }
}
