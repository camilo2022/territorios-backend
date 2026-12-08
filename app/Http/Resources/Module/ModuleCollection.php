<?php

namespace App\Http\Resources\Module;

use App\Support\AuditResolver;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista de módulos (all):
 *
 * { "modules": [ { id, has_audits, name, icon, sort_order, created_at, updated_at, deleted_at,
 *                  submodules: [{id, name, url, icon, sort_order, module_id, permission_id, permission: {id, name, title} | null}] } ],
 *   "meta": { "pagination": { total, count, per_page, current_page, total_pages } } }
 */
class ModuleCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Module::class, $this->collection->pluck('id')->all());

        return [
            'modules' => $this->collection->map(function ($module) use ($audited) {
                return [
                    'id' => $module->id,
                    'has_audits' => isset($audited[$module->id]),
                    'name' => $module->name,
                    'icon' => $module->icon,
                    'sort_order' => $module->sort_order,
                    'created_at' => $this->formatDate($module->created_at),
                    'updated_at' => $this->formatDate($module->updated_at),
                    'deleted_at' => $this->formatDate($module->deleted_at),
                    'submodules' => $module->submodules->map(fn ($submodule) => [
                        'id' => $submodule->id,
                        'name' => $submodule->name,
                        'url' => $submodule->url,
                        'icon' => $submodule->icon,
                        'sort_order' => $submodule->sort_order,
                        'module_id' => $submodule->module_id,
                        'permission_id' => $submodule->permission_id,
                        'permission' => $submodule->permission ? [
                            'id' => $submodule->permission->id,
                            'name' => $submodule->permission->name,
                            'title' => $submodule->permission->title,
                        ] : null,
                    ])->values(),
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
