<?php

namespace App\Http\Resources\User;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un usuario (find, store, update, delete, restore, login y /auth/user):
 *
 * { "user": { id, person_id, username, active, name, email, created_at, updated_at, deleted_at,
 *             person: {id, congregation_id, first_name, middle_name, last_name, second_last_name, full_name, email, phone} | null,
 *             roles: [{id, name, title}], permissions: [{id, name, title}] (directos),
 *             congregations: [{id, name}] }  }
 *
 * `roles`, `permissions` y `congregations` solo salen si la relación está cargada.
 */
class UserResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'user' => [
                'id' => $this->id,
                'person_id' => $this->person_id,
                'username' => $this->username,
                'active' => (bool) $this->active,
                'name' => $this->name,
                'email' => $this->email,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'person' => $this->person ? [
                    'id' => $this->person->id,
                    'congregation_id' => $this->person->congregation_id,
                    'first_name' => $this->person->first_name,
                    'middle_name' => $this->person->middle_name,
                    'last_name' => $this->person->last_name,
                    'second_last_name' => $this->person->second_last_name,
                    'full_name' => $this->person->full_name,
                    'email' => $this->person->email,
                    'phone' => $this->person->phone,
                ] : null,
                'roles' => $this->whenLoaded('roles', fn () => $this->roles->map(fn ($role) => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'title' => $role->title,
                ])->values()),
                'permissions' => $this->whenLoaded('permissions', fn () => $this->permissions->map(fn ($permission) => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'title' => $permission->title,
                ])->values()),
                'congregations' => $this->whenLoaded('congregations', fn () => $this->congregations->map(fn ($congregation) => [
                    'id' => $congregation->id,
                    'name' => $congregation->name,
                ])->values()),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
