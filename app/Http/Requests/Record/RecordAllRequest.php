<?php

namespace App\Http\Requests\Record;

use App\Services\PermissionService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/** Listar registro de predicación (búsqueda, orden, paginación e inactivos). */
class RecordAllRequest extends FormRequest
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
        return ['records.all'];
    }

    public function rules(): array
    {
        return [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'search' => ['nullable', 'string'],
            'column' => ['nullable', 'string'],
            'dir' => ['nullable', 'in:asc,desc'],
            'territory_id' => ['nullable', 'integer'],
            'captain_id' => ['nullable', 'integer'],
            'completed' => ['nullable', 'boolean'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'per_page' => 'Registros por pagina',
            'search' => 'Filtro de busqueda',
            'column' => 'Columna a ordenar',
            'dir' => 'Sentido del orden',
            'territory_id' => 'territory_id',
            'captain_id' => 'captain_id',
            'completed' => 'completed',
            'from' => 'from',
            'to' => 'to',
        ];
    }

    public function messages(): array
    {
        return [
            'date' => 'El campo :attribute debe ser una fecha.',
        ];
    }
}
