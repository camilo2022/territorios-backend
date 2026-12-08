<?php

namespace App\Http\Resources\Location;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Respuesta de un registro: `data.neighborhood` = objeto con los campos listados abajo.
 * geometry solo viene con ?with_geometry=1. congregation = {id,name} de la congregación asignada o null. Conteos: blocks_count, free_blocks_count, territories_count. city con department.country.
 */
class NeighborhoodResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'neighborhood' => [
                'id' => $this->id,
                'city_id' => $this->city_id,
                'name' => $this->name,
                'center_lat' => $this->center_lat,
                'center_lng' => $this->center_lng,
                'color' => $this->color,
                'notes' => $this->notes,
                ...($request->boolean('with_geometry') ? ['geometry' => $this->geometry] : []),
                'blocks_count' => $this->blocks_count,
                'free_blocks_count' => $this->free_blocks_count,
                'territories_count' => $this->territories_count,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'city' => $this->city,
                'congregation' => $this->congregations->first()?->only(['id', 'name']),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
