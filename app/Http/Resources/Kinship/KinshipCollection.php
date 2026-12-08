<?php

namespace App\Http\Resources\Kinship;

use App\Support\AuditResolver;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista paginada del catálogo «parentesco».
 * Forma: { kinships: [{ id, has_audits, item_id, name, description, created_at, updated_at, deleted_at }], meta: { pagination: { total, count, per_page, current_page, total_pages } } }
 */
class KinshipCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Catalogs\Kinship::class, $this->collection->pluck('id')->all());

        return [
            'kinships' => $this->collection->map(function ($kinship) use ($audited) {
                return [
                    'id' => $kinship->id,
                    'has_audits' => isset($audited[$kinship->id]),
                    'item_id' => $kinship->item_id,
                    'name' => $kinship->name,
                    'description' => $kinship->description,
                    'created_at' => $this->formatDate($kinship->created_at),
                    'updated_at' => $this->formatDate($kinship->updated_at),
                    'deleted_at' => $this->formatDate($kinship->deleted_at),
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
