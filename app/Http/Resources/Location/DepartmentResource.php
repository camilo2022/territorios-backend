<?php

namespace App\Http\Resources\Location;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Respuesta de un registro: `data.department` = objeto con los campos listados abajo.
 * Relaciones: country {id,name,iso2}.
 */
class DepartmentResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'department' => [
                'id' => $this->id,
                'country_id' => $this->country_id,
                'name' => $this->name,
                'state_code' => $this->state_code,
                'type' => $this->type,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'cities_count' => $this->cities_count,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'country' => $this->country,
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
