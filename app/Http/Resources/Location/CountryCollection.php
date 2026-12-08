<?php

namespace App\Http\Resources\Location;

use Carbon\Carbon;
use App\Support\AuditResolver;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Respuesta de lista: `data.countries` = arreglo de objetos con los mismos campos del Resource + `has_audits`;
 * `data.meta.pagination` = {total, count, per_page, current_page, total_pages}.
 * Relaciones/conteos: departments_count (withCount).
 */
class CountryCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Country::class, $this->collection->pluck('id')->all());
        return [
            'countries' => $this->collection->map(function ($country) use ($audited, $request) {
                return [
                    'id' => $country->id,
                    'has_audits' => isset($audited[$country->id]),
                    'name' => $country->name,
                    'iso3' => $country->iso3,
                    'iso2' => $country->iso2,
                    'numeric_code' => $country->numeric_code,
                    'phone_code' => $country->phone_code,
                    'currency' => $country->currency,
                    'currency_name' => $country->currency_name,
                    'currency_symbol' => $country->currency_symbol,
                    'tld' => $country->tld,
                    'native' => $country->native,
                    'nationality' => $country->nationality,
                    'latitude' => $country->latitude,
                    'longitude' => $country->longitude,
                    'emoji' => $country->emoji,
                    'emoji_u' => $country->emoji_u,
                    'departments_count' => $country->departments_count,
                    'created_at' => $this->formatDate($country->created_at),
                    'updated_at' => $this->formatDate($country->updated_at),
                    'deleted_at' => $this->formatDate($country->deleted_at),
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
