<?php

namespace App\Http\Resources\Territory;

use Carbon\Carbon;
use App\Support\AuditResolver;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Respuesta de lista: `data.territories` = arreglo de objetos con los mismos campos del Resource + `has_audits`;
 * `data.meta.pagination` = {total, count, per_page, current_page, total_pages}.
 * Avance (TerritoryService::statsFor): total_blocks, complete_blocks, partial_blocks, pending_blocks, progress (0-100), cycle_started_at (Y-m-d|null) y map_status (recent|stale|pending). geometry solo con ?with_geometry=1. last_record {id,performed_on,completed,captain}|null, blocks [{id,code,last_worked_at}] y next_outing {id,scheduled_at,captain_id,captain}|null solo en find.
 */
class TerritoryCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Territory::class, $this->collection->pluck('id')->all());
        return [
            'territories' => $this->collection->map(function ($territory) use ($audited, $request) {
                return [
                    'id' => $territory->id,
                    'has_audits' => isset($audited[$territory->id]),
                    'congregation_id' => $territory->congregation_id,
                    'neighborhood_id' => $territory->neighborhood_id,
                    'number' => $territory->number,
                    'name' => $territory->name,
                    'color' => $territory->color,
                    ...($request->boolean('with_geometry') ? ['geometry' => $territory->geometry] : []),
                    'center_lat' => $territory->center_lat,
                    'center_lng' => $territory->center_lng,
                    'status' => $territory->status,
                    'last_worked_at' => $territory->last_worked_at?->format('Y-m-d'),
                    'last_completed_at' => $territory->last_completed_at?->format('Y-m-d'),
                    'notes' => $territory->notes,
                    'created_at' => $this->formatDate($territory->created_at),
                    'updated_at' => $this->formatDate($territory->updated_at),
                    'deleted_at' => $this->formatDate($territory->deleted_at),
                    'total_blocks' => $territory->total_blocks,
                    'complete_blocks' => $territory->complete_blocks,
                    'partial_blocks' => $territory->partial_blocks,
                    'pending_blocks' => $territory->pending_blocks,
                    'progress' => $territory->progress,
                    'cycle_started_at' => $territory->cycle_started_at,
                    'map_status' => $territory->map_status,
                    'neighborhood' => $territory->neighborhood,
                    'congregation' => $territory->congregation,
                    ...(array_key_exists('last_record', $territory->getAttributes()) ? ['last_record' => $territory->last_record] : []),
                    ...($territory->relationLoaded('blocks') ? ['blocks' => $territory->blocks->map(fn ($block) => ['id' => $block->id, 'code' => $block->code, 'last_worked_at' => $block->last_worked_at?->format('Y-m-d')])->values()] : []),
                    ...(array_key_exists('next_outing', $territory->getAttributes()) ? ['next_outing' => $territory->next_outing] : []),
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
