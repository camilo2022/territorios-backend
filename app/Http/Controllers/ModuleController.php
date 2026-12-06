<?php

namespace App\Http\Controllers;

use App\Models\Module;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ModuleController extends CrudController
{
    protected string $model = Module::class;
    protected array $with = ['submodules.permission:id,name,title'];
    protected array $search = ['name'];
    protected array $sortable = ['id', 'name', 'sort_order', 'created_at'];

    protected function labels(): array
    {
        return ['name' => 'Nombre', 'icon' => 'Ícono', 'sort_order' => 'Orden'];
    }

    protected function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('modules', 'name')->ignore($model?->id)],
            'icon' => ['required', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
