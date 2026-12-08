<?php

namespace App\Http\Resources\Block;

use Carbon\Carbon;
use App\Support\AuditResolver;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Respuesta de lista: `data.blocks` = arreglo de objetos con los mismos campos del Resource + `has_audits`;
 * `data.meta.pagination` = {total, count, per_page, current_page, total_pages}.
 * geometry solo con ?with_geometry=1. cycle_status (pending|partial|complete) y map_status (recent|stale|pending) solo cuando se filtra por territory_id. territory {id,number,name,color}; neighborhood {id,name,city_id}.
 */
class BlockCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Block::class, $this->collection->pluck('id')->all());
        return [
            'blocks' => $this->collection->map(function ($block) use ($audited, $request) {
                return [
                    'id' => $block->id,
                    'has_audits' => isset($audited[$block->id]),
                    'neighborhood_id' => $block->neighborhood_id,
                    'congregation_id' => $block->congregation_id,
                    'territory_id' => $block->territory_id,
                    'code' => $block->code,
                    'source' => $block->source,
                    'source_ref' => $block->source_ref,
                    ...($request->boolean('with_geometry') ? ['geometry' => $block->geometry] : []),
                    'center_lat' => $block->center_lat,
                    'center_lng' => $block->center_lng,
                    'sort_order' => $block->sort_order,
                    'buildings_count' => $block->buildings_count,
                    'notes' => $block->notes,
                    'last_worked_at' => $block->last_worked_at?->format('Y-m-d'),
                    'created_at' => $this->formatDate($block->created_at),
                    'updated_at' => $this->formatDate($block->updated_at),
                    'deleted_at' => $this->formatDate($block->deleted_at),
                    ...(array_key_exists('cycle_status', $block->getAttributes()) ? ['cycle_status' => $block->cycle_status, 'map_status' => $block->map_status] : []),
                    'territory' => $block->territory,
                    'neighborhood' => $block->neighborhood,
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
