<?php

namespace App\Http\Resources\User;

use App\Support\AuditResolver;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista de usuarios (all):
 *
 * { "users": [ { id, has_audits, person_id, username, active, name, email, created_at, updated_at, deleted_at,
 *                person: {...}, roles: [{id, name, title}], permissions: [{id, name, title}], congregations: [{id, name}] } ],
 *   "meta": { "pagination": { total, count, per_page, current_page, total_pages } } }
 */
class UserCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\User::class, $this->collection->pluck('id')->all());

        return [
            'users' => $this->collection->map(function ($user) use ($audited) {
                return [
                    'id' => $user->id,
                    'has_audits' => isset($audited[$user->id]),
                    'person_id' => $user->person_id,
                    'username' => $user->username,
                    'active' => (bool) $user->active,
                    'name' => $user->name,
                    'email' => $user->email,
                    'created_at' => $this->formatDate($user->created_at),
                    'updated_at' => $this->formatDate($user->updated_at),
                    'deleted_at' => $this->formatDate($user->deleted_at),
                    'person' => $user->person ? [
                        'id' => $user->person->id,
                        'congregation_id' => $user->person->congregation_id,
                        'first_name' => $user->person->first_name,
                        'middle_name' => $user->person->middle_name,
                        'last_name' => $user->person->last_name,
                        'second_last_name' => $user->person->second_last_name,
                        'full_name' => $user->person->full_name,
                        'email' => $user->person->email,
                        'phone' => $user->person->phone,
                    ] : null,
                    'roles' => $user->roles->map(fn ($role) => ['id' => $role->id, 'name' => $role->name, 'title' => $role->title])->values(),
                    'permissions' => $user->permissions->map(fn ($permission) => ['id' => $permission->id, 'name' => $permission->name, 'title' => $permission->title])->values(),
                    'congregations' => $user->congregations->map(fn ($congregation) => ['id' => $congregation->id, 'name' => $congregation->name])->values(),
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
