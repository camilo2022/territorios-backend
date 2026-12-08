<?php

namespace App\Http\Resources\Role;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un rol (find, store, update):
 *
 * { "role": { id, name, title, description, created_at, updated_at, permissions: [{id, name, title}] } }
 *
 * `permissions` solo sale si la relación está cargada.
 */
class RoleResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'role' => [
                'id' => $this->id,
                'name' => $this->name,
                'title' => $this->title,
                'description' => $this->description,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'permissions' => $this->whenLoaded('permissions', fn () => $this->permissions->map(fn ($permission) => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'title' => $permission->title,
                ])->values()),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
