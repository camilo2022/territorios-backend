<?php

namespace App\Http\Resources\Rank;

use App\Support\AuditResolver;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista paginada del catálogo «rango».
 * Forma: { ranks: [{ id, has_audits, item_id, name, description, created_at, updated_at, deleted_at }], meta: { pagination: { total, count, per_page, current_page, total_pages } } }
 */
class RankCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Catalogs\Rank::class, $this->collection->pluck('id')->all());

        return [
            'ranks' => $this->collection->map(function ($rank) use ($audited) {
                return [
                    'id' => $rank->id,
                    'has_audits' => isset($audited[$rank->id]),
                    'item_id' => $rank->item_id,
                    'name' => $rank->name,
                    'description' => $rank->description,
                    'created_at' => $this->formatDate($rank->created_at),
                    'updated_at' => $this->formatDate($rank->updated_at),
                    'deleted_at' => $this->formatDate($rank->deleted_at),
                    'assignments' => $rank->assignments->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values(),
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
