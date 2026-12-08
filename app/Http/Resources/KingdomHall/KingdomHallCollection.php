<?php

namespace App\Http\Resources\KingdomHall;

use Carbon\Carbon;
use App\Support\AuditResolver;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista de salones: `data.kingdom_halls[]` + `data.meta.pagination`. Cada salón: id, has_audits, name, neighborhood_id, address,
 * latitude, longitude, notes, created_at/updated_at/deleted_at y neighborhood {id,name,city_id, city:{id,name,department_id, department:{id,name,country_id, country:{id,name}}}}.
 */
class KingdomHallCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\KingdomHall::class, $this->collection->pluck('id')->all());
        return [
            'kingdom_halls' => $this->collection->map(function ($kingdom_hall) use ($audited) {
                return [
                    'has_audits' => isset($audited[$kingdom_hall->id]),
                    'id' => $kingdom_hall->id,
                    'name' => $kingdom_hall->name,
                    'neighborhood_id' => $kingdom_hall->neighborhood_id,
                    'address' => $kingdom_hall->address,
                    'latitude' => $kingdom_hall->latitude,
                    'longitude' => $kingdom_hall->longitude,
                    'notes' => $kingdom_hall->notes,
                    'created_at' => $this->formatDate($kingdom_hall->created_at),
                    'updated_at' => $this->formatDate($kingdom_hall->updated_at),
                    'deleted_at' => $this->formatDate($kingdom_hall->deleted_at),
                    'neighborhood' => $kingdom_hall->neighborhood,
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
