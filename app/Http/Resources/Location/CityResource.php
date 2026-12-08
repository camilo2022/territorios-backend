<?php

namespace App\Http\Resources\Location;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Respuesta de un registro: `data.city` = objeto con los campos listados abajo.
 * Relaciones: department {id,name,country_id} con country {id,name}.
 */
class CityResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'city' => [
                'id' => $this->id,
                'department_id' => $this->department_id,
                'name' => $this->name,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'neighborhoods_count' => $this->neighborhoods_count,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'department' => $this->department,
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
