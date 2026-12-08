<?php

namespace App\Http\Resources\Location;

use Carbon\Carbon;
use App\Support\AuditResolver;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Respuesta de lista: `data.neighborhoods` = arreglo de objetos con los mismos campos del Resource + `has_audits`;
 * `data.meta.pagination` = {total, count, per_page, current_page, total_pages}.
 * geometry solo viene con ?with_geometry=1. congregation = {id,name} de la congregación asignada o null. Conteos: blocks_count, free_blocks_count, territories_count. city con department.country.
 */
class NeighborhoodCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Neighborhood::class, $this->collection->pluck('id')->all());
        return [
            'neighborhoods' => $this->collection->map(function ($neighborhood) use ($audited, $request) {
                return [
                    'id' => $neighborhood->id,
                    'has_audits' => isset($audited[$neighborhood->id]),
                    'city_id' => $neighborhood->city_id,
                    'name' => $neighborhood->name,
                    'center_lat' => $neighborhood->center_lat,
                    'center_lng' => $neighborhood->center_lng,
                    'color' => $neighborhood->color,
                    'notes' => $neighborhood->notes,
                    ...($request->boolean('with_geometry') ? ['geometry' => $neighborhood->geometry] : []),
                    'blocks_count' => $neighborhood->blocks_count,
                    'free_blocks_count' => $neighborhood->free_blocks_count,
                    'territories_count' => $neighborhood->territories_count,
                    'created_at' => $this->formatDate($neighborhood->created_at),
                    'updated_at' => $this->formatDate($neighborhood->updated_at),
                    'deleted_at' => $this->formatDate($neighborhood->deleted_at),
                    'city' => $neighborhood->city,
                    'congregation' => $neighborhood->congregations->first()?->only(['id', 'name']),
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
