<?php

namespace App\Http\Resources\Location;

use Carbon\Carbon;
use App\Support\AuditResolver;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Respuesta de lista: `data.cities` = arreglo de objetos con los mismos campos del Resource + `has_audits`;
 * `data.meta.pagination` = {total, count, per_page, current_page, total_pages}.
 * Relaciones: department {id,name,country_id} con country {id,name}.
 */
class CityCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\City::class, $this->collection->pluck('id')->all());
        return [
            'cities' => $this->collection->map(function ($city) use ($audited, $request) {
                return [
                    'id' => $city->id,
                    'has_audits' => isset($audited[$city->id]),
                    'department_id' => $city->department_id,
                    'name' => $city->name,
                    'latitude' => $city->latitude,
                    'longitude' => $city->longitude,
                    'neighborhoods_count' => $city->neighborhoods_count,
                    'created_at' => $this->formatDate($city->created_at),
                    'updated_at' => $this->formatDate($city->updated_at),
                    'deleted_at' => $this->formatDate($city->deleted_at),
                    'department' => $city->department,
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
