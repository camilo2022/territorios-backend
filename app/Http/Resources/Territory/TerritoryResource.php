<?php

namespace App\Http\Resources\Territory;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Respuesta de un registro: `data.territory` = objeto con los campos listados abajo.
 * Avance (TerritoryService::statsFor): total_blocks, complete_blocks, partial_blocks, pending_blocks, progress (0-100), cycle_started_at (Y-m-d|null) y map_status (recent|stale|pending). geometry solo con ?with_geometry=1. last_record {id,performed_on,completed,captain}|null, blocks [{id,code,last_worked_at}] y next_outing {id,scheduled_at,captain_id,captain}|null solo en find.
 */
class TerritoryResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'territory' => [
                'id' => $this->id,
                'congregation_id' => $this->congregation_id,
                'neighborhood_id' => $this->neighborhood_id,
                'number' => $this->number,
                'name' => $this->name,
                'color' => $this->color,
                ...($request->boolean('with_geometry') ? ['geometry' => $this->geometry] : []),
                'center_lat' => $this->center_lat,
                'center_lng' => $this->center_lng,
                'status' => $this->status,
                'last_worked_at' => $this->last_worked_at?->format('Y-m-d'),
                'last_completed_at' => $this->last_completed_at?->format('Y-m-d'),
                'notes' => $this->notes,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'total_blocks' => $this->total_blocks,
                'complete_blocks' => $this->complete_blocks,
                'partial_blocks' => $this->partial_blocks,
                'pending_blocks' => $this->pending_blocks,
                'progress' => $this->progress,
                'cycle_started_at' => $this->cycle_started_at,
                'map_status' => $this->map_status,
                'neighborhood' => $this->neighborhood,
                'congregation' => $this->congregation,
                ...(array_key_exists('last_record', $this->getAttributes()) ? ['last_record' => $this->last_record] : []),
                ...($this->relationLoaded('blocks') ? ['blocks' => $this->blocks->map(fn ($block) => ['id' => $block->id, 'code' => $block->code, 'last_worked_at' => $block->last_worked_at?->format('Y-m-d')])->values()] : []),
                ...(array_key_exists('next_outing', $this->getAttributes()) ? ['next_outing' => $this->next_outing] : []),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
