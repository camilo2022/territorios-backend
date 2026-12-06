<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends CrudController
{
    protected string $model = Role::class;
    protected array $with = ['permissions:id,name,title'];
    protected array $search = ['name', 'title', 'description'];
    protected array $sortable = ['id', 'name', 'title', 'created_at'];

    protected function labels(): array
    {
        return ['name' => 'Nombre', 'title' => 'Título', 'description' => 'Descripción', 'permission_ids' => 'Permisos'];
    }

    protected function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'alpha_dash:ascii', 'max:60', Rule::unique('roles', 'name')->where('guard_name', 'api')->ignore($model?->id)],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ];
    }

    protected function saved(Model $model, array $data, Request $request): void
    {
        if (array_key_exists('permission_ids', $data)) {
            $model->syncPermissions(\App\Models\Permission::whereIn('id', $data['permission_ids'] ?? [])->get());
        }
    }

    // Los roles no se eliminan (los usuarios dependen de ellos); se editan sus permisos
    public function delete(Request $request, $id)
    {
        return $this->errorResponse(['message' => 'Los roles no se eliminan. Quítale los permisos si ya no se usa.'], 405);
    }
}
