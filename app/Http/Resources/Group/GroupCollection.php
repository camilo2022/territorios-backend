<?php

namespace App\Http\Resources\Group;

use Carbon\Carbon;
use App\Support\AuditResolver;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista de grupos: `data.groups[]` + `data.meta.pagination`. Cada grupo: id, has_audits, congregation_id, number, name,
 * captain_id, assistant_id, created_at/updated_at/deleted_at, congregation {id,name}, captain {id, nombres... , full_name}, assistant (igual).
 */
class GroupCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Group::class, $this->collection->pluck('id')->all());
        return [
            'groups' => $this->collection->map(function ($group) use ($audited) {
                return [
                    'has_audits' => isset($audited[$group->id]),
                    'id' => $group->id,
                    'congregation_id' => $group->congregation_id,
                    'number' => $group->number,
                    'name' => $group->name,
                    'captain_id' => $group->captain_id,
                    'assistant_id' => $group->assistant_id,
                    'created_at' => $this->formatDate($group->created_at),
                    'updated_at' => $this->formatDate($group->updated_at),
                    'deleted_at' => $this->formatDate($group->deleted_at),
                    'congregation' => $group->congregation,
                    'captain' => $group->captain,
                    'assistant' => $group->assistant,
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
