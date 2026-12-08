<?php

namespace App\Http\Resources\Module;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un módulo del menú (find, store, update, delete, restore):
 *
 * { "module": { id, name, icon, sort_order, created_at, updated_at, deleted_at,
 *               submodules: [{id, name, url, icon, sort_order, module_id, permission_id, permission: {id, name, title} | null}] } }
 *
 * `submodules` solo sale si la relación está cargada.
 */
class ModuleResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'module' => [
                'id' => $this->id,
                'name' => $this->name,
                'icon' => $this->icon,
                'sort_order' => $this->sort_order,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'submodules' => $this->whenLoaded('submodules', fn () => $this->submodules->map(fn ($submodule) => [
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
                ])->values()),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
