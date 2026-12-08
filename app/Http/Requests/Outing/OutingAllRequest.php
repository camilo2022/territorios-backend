<?php

namespace App\Http\Requests\Outing;

use App\Services\PermissionService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/** Listar salida (búsqueda, orden, paginación e inactivos). */
class OutingAllRequest extends FormRequest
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
        return ['outings.all'];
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
            'status' => ['nullable', 'string'],
            'week' => ['nullable', 'string', 'regex:/^\d{4}-W\d{1,2}$/'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'upcoming' => ['nullable', 'boolean'],
            'mine' => ['nullable', 'boolean'],
            'congregation_id' => ['nullable', 'integer'],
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
            'status' => 'status',
            'week' => 'week',
            'from' => 'from',
            'to' => 'to',
            'upcoming' => 'upcoming',
            'mine' => 'mine',
            'congregation_id' => 'congregation_id',
        ];
    }

    public function messages(): array
    {
        return [
            'regex' => 'El formato de :attribute no es válido.',
            'date' => 'El campo :attribute debe ser una fecha.',
        ];
    }
}
