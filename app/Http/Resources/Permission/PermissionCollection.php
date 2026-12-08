<?php

namespace App\Http\Resources\Permission;

use App\Support\AuditResolver;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista de permisos (all):
 *
 * { "permissions": [ { id, has_audits, name, title, description, created_at, updated_at } ],
 *   "meta": { "pagination": { total, count, per_page, current_page, total_pages } } }
 */
class PermissionCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Permission::class, $this->collection->pluck('id')->all());

        return [
            'permissions' => $this->collection->map(function ($permission) use ($audited) {
                return [
                    'id' => $permission->id,
                    'has_audits' => isset($audited[$permission->id]),
                    'name' => $permission->name,
                    'title' => $permission->title,
                    'description' => $permission->description,
                    'created_at' => $this->formatDate($permission->created_at),
                    'updated_at' => $this->formatDate($permission->updated_at),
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
