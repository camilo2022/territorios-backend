<?php

namespace App\Http\Resources\Permission;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un permiso (find, store, update):
 *
 * { "permission": { id, name, title, description, created_at, updated_at } }
 */
class PermissionResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'permission' => [
                'id' => $this->id,
                'name' => $this->name,
                'title' => $this->title,
                'description' => $this->description,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
