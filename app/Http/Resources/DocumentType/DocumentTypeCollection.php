<?php

namespace App\Http\Resources\DocumentType;

use App\Support\AuditResolver;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista paginada del catálogo «tipo de documento».
 * Forma: { document_types: [{ id, has_audits, item_id, name, description, created_at, updated_at, deleted_at }], meta: { pagination: { total, count, per_page, current_page, total_pages } } }
 */
class DocumentTypeCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Catalogs\DocumentType::class, $this->collection->pluck('id')->all());

        return [
            'document_types' => $this->collection->map(function ($document_type) use ($audited) {
                return [
                    'id' => $document_type->id,
                    'has_audits' => isset($audited[$document_type->id]),
                    'item_id' => $document_type->item_id,
                    'name' => $document_type->name,
                    'description' => $document_type->description,
                    'created_at' => $this->formatDate($document_type->created_at),
                    'updated_at' => $this->formatDate($document_type->updated_at),
                    'deleted_at' => $this->formatDate($document_type->deleted_at),
                    'personTypes' => $document_type->personTypes->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values(),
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
