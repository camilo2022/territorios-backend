<?php

namespace App\Http\Resources\Location;

use Carbon\Carbon;
use App\Support\AuditResolver;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Respuesta de lista: `data.departments` = arreglo de objetos con los mismos campos del Resource + `has_audits`;
 * `data.meta.pagination` = {total, count, per_page, current_page, total_pages}.
 * Relaciones: country {id,name,iso2}.
 */
class DepartmentCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Department::class, $this->collection->pluck('id')->all());
        return [
            'departments' => $this->collection->map(function ($department) use ($audited, $request) {
                return [
                    'id' => $department->id,
                    'has_audits' => isset($audited[$department->id]),
                    'country_id' => $department->country_id,
                    'name' => $department->name,
                    'state_code' => $department->state_code,
                    'type' => $department->type,
                    'latitude' => $department->latitude,
                    'longitude' => $department->longitude,
                    'cities_count' => $department->cities_count,
                    'created_at' => $this->formatDate($department->created_at),
                    'updated_at' => $this->formatDate($department->updated_at),
                    'deleted_at' => $this->formatDate($department->deleted_at),
                    'country' => $department->country,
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
