<?php

namespace App\Http\Controllers;

use App\Models\Submodule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class SubmoduleController extends CrudController
{
    protected string $model = Submodule::class;
    protected array $with = ['module:id,name', 'permission:id,name,title'];
    protected array $search = ['name', 'url'];
    protected array $sortable = ['id', 'name', 'sort_order', 'created_at'];
    protected array $filters = ['module_id'];

    protected function labels(): array
    {
        return ['name' => 'Nombre', 'url' => 'Ruta', 'icon' => 'Ícono', 'module_id' => 'Módulo', 'permission_id' => 'Permiso', 'sort_order' => 'Orden'];
    }

    protected function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('submodules', 'name')->ignore($model?->id)],
            'url' => ['required', 'string', 'max:120', Rule::unique('submodules', 'url')->ignore($model?->id)],
            'icon' => ['required', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'module_id' => ['required', 'exists:modules,id'],
            'permission_id' => ['required', 'exists:permissions,id', Rule::unique('submodules', 'permission_id')->ignore($model?->id)],
        ];
    }
}
