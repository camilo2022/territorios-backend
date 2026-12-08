<?php

namespace App\Http\Resources\MaritalStatus;

use App\Support\AuditResolver;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista paginada del catálogo «estado civil».
 * Forma: { marital_statuses: [{ id, has_audits, item_id, name, description, created_at, updated_at, deleted_at }], meta: { pagination: { total, count, per_page, current_page, total_pages } } }
 */
class MaritalStatusCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Catalogs\MaritalStatus::class, $this->collection->pluck('id')->all());

        return [
            'marital_statuses' => $this->collection->map(function ($marital_status) use ($audited) {
                return [
                    'id' => $marital_status->id,
                    'has_audits' => isset($audited[$marital_status->id]),
                    'item_id' => $marital_status->item_id,
                    'name' => $marital_status->name,
                    'description' => $marital_status->description,
                    'created_at' => $this->formatDate($marital_status->created_at),
                    'updated_at' => $this->formatDate($marital_status->updated_at),
                    'deleted_at' => $this->formatDate($marital_status->deleted_at),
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
