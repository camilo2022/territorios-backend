<?php

namespace App\Http\Resources\Submodule;

use App\Support\AuditResolver;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista de submódulos (all, filtro opcional module_id):
 *
 * { "submodules": [ { id, has_audits, name, url, icon, sort_order, module_id, permission_id, created_at, updated_at, deleted_at,
 *                     module: {id, name} | null, permission: {id, name, title} | null } ],
 *   "meta": { "pagination": { total, count, per_page, current_page, total_pages } } }
 */
class SubmoduleCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Submodule::class, $this->collection->pluck('id')->all());

        return [
            'submodules' => $this->collection->map(function ($submodule) use ($audited) {
                return [
                    'id' => $submodule->id,
                    'has_audits' => isset($audited[$submodule->id]),
                    'name' => $submodule->name,
                    'url' => $submodule->url,
                    'icon' => $submodule->icon,
                    'sort_order' => $submodule->sort_order,
                    'module_id' => $submodule->module_id,
                    'permission_id' => $submodule->permission_id,
                    'created_at' => $this->formatDate($submodule->created_at),
                    'updated_at' => $this->formatDate($submodule->updated_at),
                    'deleted_at' => $this->formatDate($submodule->deleted_at),
                    'module' => $submodule->module ? ['id' => $submodule->module->id, 'name' => $submodule->module->name] : null,
                    'permission' => $submodule->permission ? [
                        'id' => $submodule->permission->id,
                        'name' => $submodule->permission->name,
                        'title' => $submodule->permission->title,
                    ] : null,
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
