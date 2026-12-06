<?php

namespace App\Http\Controllers;

use App\Models\City;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Ciudades de un departamento (filtro department_id). Cada ciudad abre sus barrios. */
class CityController extends CrudController
{
    protected string $model = City::class;
    protected array $with = ['department:id,name,country_id', 'department.country:id,name'];
    protected array $search = ['name', 'department.name'];
    protected array $sortable = ['id', 'name', 'created_at'];
    protected array $filters = ['department_id'];

    protected function labels(): array
    {
        return ['name' => 'Nombre', 'department_id' => 'Departamento', 'latitude' => 'Latitud', 'longitude' => 'Longitud'];
    }

    protected function rules(?Model $model): array
    {
        return [
            'department_id' => ['required', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ];
    }

    protected function prepare(array $data, ?Model $model, Request $request): array
    {
        $data['name'] = trim($data['name']);
        $exists = City::where('department_id', $data['department_id'])->where('name', $data['name'])->when($model, fn ($q) => $q->where('id', '!=', $model->id))->exists();
        if ($exists) {
            throw new \DomainException('Ya existe esa ciudad en el departamento.');
        }

        return $data;
    }

    /** El conteo de barrios respeta el filtro de congregación (cada una cuenta los suyos). */
    protected function query(Request $request): Builder
    {
        return parent::query($request)->withCount('neighborhoods');
    }
}
