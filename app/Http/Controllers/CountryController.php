<?php

namespace App\Http\Controllers;

use App\Models\Country;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Países (catálogo de kanri). Cada país abre sus departamentos. */
class CountryController extends CrudController
{
    protected string $model = Country::class;
    protected array $search = ['name', 'iso2'];
    protected array $sortable = ['id', 'name', 'iso2', 'created_at'];

    protected function labels(): array
    {
        return ['name' => 'Nombre', 'iso2' => 'Código ISO'];
    }

    protected function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('countries', 'name')->ignore($model?->id)],
            'iso2' => ['nullable', 'string', 'size:2', 'alpha'],
        ];
    }

    protected function prepare(array $data, ?Model $model, \Illuminate\Http\Request $request): array
    {
        $data['name'] = trim($data['name']);
        $data['iso2'] = isset($data['iso2']) ? strtoupper($data['iso2']) : null;

        return $data;
    }

    protected function query(\Illuminate\Http\Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->withCount('departments');
    }
}
