<?php

namespace App\Http\Resources\Role;

use App\Support\AuditResolver;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista de roles (all):
 *
 * { "roles": [ { id, has_audits, name, title, description, created_at, updated_at, permissions: [{id, name, title}] } ],
 *   "meta": { "pagination": { total, count, per_page, current_page, total_pages } } }
 */
class RoleCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Role::class, $this->collection->pluck('id')->all());

        return [
            'roles' => $this->collection->map(function ($role) use ($audited) {
                return [
                    'id' => $role->id,
                    'has_audits' => isset($audited[$role->id]),
                    'name' => $role->name,
                    'title' => $role->title,
                    'description' => $role->description,
                    'created_at' => $this->formatDate($role->created_at),
                    'updated_at' => $this->formatDate($role->updated_at),
                    'permissions' => $role->permissions->map(fn ($permission) => ['id' => $permission->id, 'name' => $permission->name, 'title' => $permission->title])->values(),
                ];
            }),
            'meta' => [
                'pagination' => $this->paginationMeta(),
            ],
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }

    protected function paginationMeta()
    {
        return [
            'total' => $this->total(),
            'count' => $this->count(),
            'per_page' => $this->perPage(),
            'current_page' => $this->currentPage(),
            'total_pages' => $this->lastPage(),
        ];
    }
}
