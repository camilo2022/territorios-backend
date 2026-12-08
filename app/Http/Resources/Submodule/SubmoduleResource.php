<?php

namespace App\Http\Resources\Submodule;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un submódulo del menú (find, store, update, delete, restore):
 *
 * { "submodule": { id, name, url, icon, sort_order, module_id, permission_id, created_at, updated_at, deleted_at,
 *                  module: {id, name} | null, permission: {id, name, title} | null } }
 */
class SubmoduleResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'submodule' => [
                'id' => $this->id,
                'name' => $this->name,
                'url' => $this->url,
                'icon' => $this->icon,
                'sort_order' => $this->sort_order,
                'module_id' => $this->module_id,
                'permission_id' => $this->permission_id,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'module' => $this->module ? ['id' => $this->module->id, 'name' => $this->module->name] : null,
                'permission' => $this->permission ? [
                    'id' => $this->permission->id,
                    'name' => $this->permission->name,
                    'title' => $this->permission->title,
                ] : null,
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
