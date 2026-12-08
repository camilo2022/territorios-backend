<?php

namespace App\Http\Resources\Gender;

use App\Support\AuditResolver;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista paginada del catálogo «sexo».
 * Forma: { genders: [{ id, has_audits, item_id, name, description, created_at, updated_at, deleted_at }], meta: { pagination: { total, count, per_page, current_page, total_pages } } }
 */
class GenderCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Catalogs\Gender::class, $this->collection->pluck('id')->all());

        return [
            'genders' => $this->collection->map(function ($gender) use ($audited) {
                return [
                    'id' => $gender->id,
                    'has_audits' => isset($audited[$gender->id]),
                    'item_id' => $gender->item_id,
                    'name' => $gender->name,
                    'description' => $gender->description,
                    'created_at' => $this->formatDate($gender->created_at),
                    'updated_at' => $this->formatDate($gender->updated_at),
                    'deleted_at' => $this->formatDate($gender->deleted_at),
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
