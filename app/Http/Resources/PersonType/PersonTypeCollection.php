<?php

namespace App\Http\Resources\PersonType;

use App\Support\AuditResolver;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista paginada del catálogo «tipo de persona».
 * Forma: { person_types: [{ id, has_audits, item_id, name, description, created_at, updated_at, deleted_at }], meta: { pagination: { total, count, per_page, current_page, total_pages } } }
 */
class PersonTypeCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Catalogs\PersonType::class, $this->collection->pluck('id')->all());

        return [
            'person_types' => $this->collection->map(function ($person_type) use ($audited) {
                return [
                    'id' => $person_type->id,
                    'has_audits' => isset($audited[$person_type->id]),
                    'item_id' => $person_type->item_id,
                    'name' => $person_type->name,
                    'description' => $person_type->description,
                    'created_at' => $this->formatDate($person_type->created_at),
                    'updated_at' => $this->formatDate($person_type->updated_at),
                    'deleted_at' => $this->formatDate($person_type->deleted_at),
                    'documentTypes' => $person_type->documentTypes->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values(),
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
