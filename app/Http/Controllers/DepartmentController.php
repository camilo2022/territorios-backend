<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Departamentos de un país (filtro country_id). Cada departamento abre sus ciudades. */
class DepartmentController extends CrudController
{
    protected string $model = Department::class;
    protected array $with = ['country:id,name,iso2'];
    protected array $search = ['name'];
    protected array $sortable = ['id', 'name', 'created_at'];
    protected array $filters = ['country_id'];

    protected function labels(): array
    {
        return ['name' => 'Nombre', 'country_id' => 'País'];
    }

    protected function rules(?Model $model): array
    {
        return [
            'country_id' => ['required', 'exists:countries,id'],
            'name' => ['required', 'string', 'max:100', Rule::unique('departments', 'name')->where('country_id', request('country_id', $model?->country_id))->whereNull('deleted_at')->ignore($model?->id)],
        ];
    }

    protected function prepare(array $data, ?Model $model, Request $request): array
    {
        $data['name'] = trim($data['name']);

        return $data;
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->withCount('cities');
    }
}
