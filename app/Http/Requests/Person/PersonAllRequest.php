<?php

namespace App\Http\Requests\Person;

use App\Services\PermissionService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/** Listar personas (búsqueda, orden, paginación, inactivos y filtros por congregación, rango, sexo y grupo). */
class PersonAllRequest extends FormRequest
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
        return ['people.all', 'outings.store', 'outings.update', 'groups.store', 'groups.update'];
    }

    public function rules(): array
    {
        return [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'search' => ['nullable', 'string'],
            'column' => ['nullable', 'string'],
            'dir' => ['nullable', 'in:asc,desc'],
            'with_trashed' => ['nullable', 'boolean'],
            'congregation_id' => ['nullable', 'integer'],
            'rank_id' => ['nullable', 'integer'],
            'gender_id' => ['nullable', 'integer'],
            'group_id' => ['nullable', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return [
            'per_page' => 'Registros por pagina',
            'search' => 'Filtro de busqueda',
            'column' => 'Columna a ordenar',
            'dir' => 'Sentido del orden',
            'with_trashed' => 'with_trashed',
            'congregation_id' => 'congregation_id',
            'rank_id' => 'rank_id',
            'gender_id' => 'gender_id',
            'group_id' => 'group_id',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge(['with_trashed' => $this->boolean('with_trashed')]);
    }
}
