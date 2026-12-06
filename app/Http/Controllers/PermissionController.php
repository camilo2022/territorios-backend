<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermissionController extends CrudController
{
    protected string $model = Permission::class;
    protected array $search = ['name', 'title', 'description'];
    protected array $sortable = ['id', 'name', 'title', 'created_at'];

    protected function labels(): array
    {
        return ['name' => 'Nombre', 'title' => 'Título', 'description' => 'Descripción'];
    }

    protected function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_.]+$/', Rule::unique('permissions', 'name')->where('guard_name', 'api')->ignore($model?->id)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function delete(Request $request, $id)
    {
        return $this->errorResponse(['message' => 'Los permisos no se eliminan.'], 405);
    }
}
