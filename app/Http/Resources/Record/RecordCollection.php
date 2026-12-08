<?php

namespace App\Http\Resources\Record;

use Carbon\Carbon;
use App\Support\AuditResolver;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Respuesta de lista: `data.records` = arreglo de objetos con los mismos campos del Resource + `has_audits`;
 * `data.meta.pagination` = {total, count, per_page, current_page, total_pages}.
 * territory {id,number,name,color}; captain {id,names..,full_name}; blocks [{id,preaching_record_id,block_id,status,note,block:{id,code}}].
 */
class RecordCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\PreachingRecord::class, $this->collection->pluck('id')->all());
        return [
            'records' => $this->collection->map(function ($record) use ($audited, $request) {
                return [
                    'id' => $record->id,
                    'has_audits' => isset($audited[$record->id]),
                    'client_uuid' => $record->client_uuid,
                    'outing_id' => $record->outing_id,
                    'territory_id' => $record->territory_id,
                    'captain_id' => $record->captain_id,
                    'cycle_id' => $record->cycle_id,
                    'performed_on' => $record->performed_on?->format('Y-m-d'),
                    'completed' => $record->completed,
                    'participants' => $record->participants,
                    'duration_minutes' => $record->duration_minutes,
                    'observations' => $record->observations,
                    'created_at' => $this->formatDate($record->created_at),
                    'updated_at' => $this->formatDate($record->updated_at),
                    'deleted_at' => $this->formatDate($record->deleted_at),
                    'territory' => $record->territory,
                    'captain' => $record->captain,
                    'blocks' => $record->blocks,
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
