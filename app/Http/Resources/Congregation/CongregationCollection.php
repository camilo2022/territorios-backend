<?php

namespace App\Http\Resources\Congregation;

use Carbon\Carbon;
use App\Support\AuditResolver;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista de congregaciones: `data.congregations[]` + `data.meta.pagination`. Cada una: id, has_audits, code, name, city_id,
 * kingdom_hall_id, weekday_meeting_day/time, weekend_meeting_day/time, created_at/updated_at/deleted_at, kingdom_hall {id,name,address,latitude,longitude,neighborhood_id},
 * city {id,name,department_id, department:{id,name,country_id, country:{id,name}}} y los conteos neighborhoods_count, users_count, territories_count.
 */
class CongregationCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Congregation::class, $this->collection->pluck('id')->all());
        return [
            'congregations' => $this->collection->map(function ($congregation) use ($audited) {
                return [
                    'has_audits' => isset($audited[$congregation->id]),
                    'id' => $congregation->id,
                    'code' => $congregation->code,
                    'name' => $congregation->name,
                    'city_id' => $congregation->city_id,
                    'kingdom_hall_id' => $congregation->kingdom_hall_id,
                    'weekday_meeting_day' => $congregation->weekday_meeting_day,
                    'weekday_meeting_time' => $congregation->weekday_meeting_time,
                    'weekend_meeting_day' => $congregation->weekend_meeting_day,
                    'weekend_meeting_time' => $congregation->weekend_meeting_time,
                    'created_at' => $this->formatDate($congregation->created_at),
                    'updated_at' => $this->formatDate($congregation->updated_at),
                    'deleted_at' => $this->formatDate($congregation->deleted_at),
                    'kingdom_hall' => $congregation->kingdomHall,
                    'city' => $congregation->city,
                    'neighborhoods_count' => $congregation->neighborhoods_count,
                    'users_count' => $congregation->users_count,
                    'territories_count' => $congregation->territories_count,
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
