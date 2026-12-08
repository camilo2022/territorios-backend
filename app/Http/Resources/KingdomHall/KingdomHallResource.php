<?php

namespace App\Http\Resources\KingdomHall;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un salón: `data.kingdom_hall` con los campos de `data.kingdom_halls[]` (sin has_audits).
 */
class KingdomHallResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'kingdom_hall' => [
                'id' => $this->id,
                'name' => $this->name,
                'neighborhood_id' => $this->neighborhood_id,
                'address' => $this->address,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'notes' => $this->notes,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'neighborhood' => $this->neighborhood,
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
