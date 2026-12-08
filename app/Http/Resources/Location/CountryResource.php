<?php

namespace App\Http\Resources\Location;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Respuesta de un registro: `data.country` = objeto con los campos listados abajo.
 * Relaciones/conteos: departments_count (withCount).
 */
class CountryResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'country' => [
                'id' => $this->id,
                'name' => $this->name,
                'iso3' => $this->iso3,
                'iso2' => $this->iso2,
                'numeric_code' => $this->numeric_code,
                'phone_code' => $this->phone_code,
                'currency' => $this->currency,
                'currency_name' => $this->currency_name,
                'currency_symbol' => $this->currency_symbol,
                'tld' => $this->tld,
                'native' => $this->native,
                'nationality' => $this->nationality,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'emoji' => $this->emoji,
                'emoji_u' => $this->emoji_u,
                'departments_count' => $this->departments_count,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
