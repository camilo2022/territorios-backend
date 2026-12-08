<?php

namespace App\Http\Resources\Block;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Respuesta de un registro: `data.block` = objeto con los campos listados abajo.
 * geometry solo con ?with_geometry=1. cycle_status (pending|partial|complete) y map_status (recent|stale|pending) solo cuando se filtra por territory_id. territory {id,number,name,color}; neighborhood {id,name,city_id}.
 */
class BlockResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'block' => [
                'id' => $this->id,
                'neighborhood_id' => $this->neighborhood_id,
                'congregation_id' => $this->congregation_id,
                'territory_id' => $this->territory_id,
                'code' => $this->code,
                'source' => $this->source,
                'source_ref' => $this->source_ref,
                ...($request->boolean('with_geometry') ? ['geometry' => $this->geometry] : []),
                'center_lat' => $this->center_lat,
                'center_lng' => $this->center_lng,
                'sort_order' => $this->sort_order,
                'buildings_count' => $this->buildings_count,
                'notes' => $this->notes,
                'last_worked_at' => $this->last_worked_at?->format('Y-m-d'),
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                ...(array_key_exists('cycle_status', $this->getAttributes()) ? ['cycle_status' => $this->cycle_status, 'map_status' => $this->map_status] : []),
                'territory' => $this->territory,
                'neighborhood' => $this->neighborhood,
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
