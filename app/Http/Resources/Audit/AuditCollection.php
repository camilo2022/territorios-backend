<?php

namespace App\Http\Resources\Audit;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Historial de cambios (/{recurso}/audit/{id} y /audits/all), el más reciente primero:
 *
 * { "audits": [ { id, event, model (nombre corto del modelo), model_id, user (nombre) | null, ip_address,
 *                 old_values, new_values, created_at } ],
 *   "meta": { "pagination": { total, count, per_page, current_page, total_pages } } }
 */
class AuditCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'audits' => $this->collection->map(function ($audit) {
                return [
                    'id' => $audit->id,
                    'event' => $audit->event,
                    'model' => class_basename($audit->auditable_type),
                    'model_id' => $audit->auditable_id,
                    'user' => $audit->user?->name,
                    'ip_address' => $audit->ip_address,
                    'old_values' => $audit->old_values,
                    'new_values' => $audit->new_values,
                    'created_at' => $this->formatDate($audit->created_at),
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
