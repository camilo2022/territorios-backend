<?php

namespace App\Http\Resources\Assignment;

use App\Support\AuditResolver;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista paginada del catálogo «asignación».
 * Forma: { assignments: [{ id, has_audits, item_id, name, description, created_at, updated_at, deleted_at }], meta: { pagination: { total, count, per_page, current_page, total_pages } } }
 */
class AssignmentCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Catalogs\Assignment::class, $this->collection->pluck('id')->all());

        return [
            'assignments' => $this->collection->map(function ($assignment) use ($audited) {
                return [
                    'id' => $assignment->id,
                    'has_audits' => isset($audited[$assignment->id]),
                    'item_id' => $assignment->item_id,
                    'name' => $assignment->name,
                    'description' => $assignment->description,
                    'created_at' => $this->formatDate($assignment->created_at),
                    'updated_at' => $this->formatDate($assignment->updated_at),
                    'deleted_at' => $this->formatDate($assignment->deleted_at),
                    'ranks' => $assignment->ranks->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values(),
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
