<?php

namespace App\Http\Resources\Outing;

use Carbon\Carbon;
use App\Support\AuditResolver;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Respuesta de lista: `data.outings` = arreglo de objetos con los mismos campos del Resource + `has_audits`;
 * `data.meta.pagination` = {total, count, per_page, current_page, total_pages}.
 * territory {id,congregation_id,number,name,color,center_lat,center_lng,last_worked_at(Y-m-d)} con congregation {id,name}; captain/auxiliary {id,names..,full_name}; host con address/latitude/longitude; blocks [{id,code}]; record {id,outing_id,performed_on,completed}|null; warnings [texto] (territorio trabajado hace pocos dias).
 */
class OutingCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $audited = AuditResolver::auditedIds(\App\Models\Outing::class, $this->collection->pluck('id')->all());
        return [
            'outings' => $this->collection->map(function ($outing) use ($audited, $request) {
                return [
                    'id' => $outing->id,
                    'has_audits' => isset($audited[$outing->id]),
                    'scheduled_at' => $this->formatDate($outing->scheduled_at),
                    'territory_id' => $outing->territory_id,
                    'captain_id' => $outing->captain_id,
                    'auxiliary_id' => $outing->auxiliary_id,
                    'host_person_id' => $outing->host_person_id,
                    'status' => $outing->status,
                    'notes' => $outing->notes,
                    'created_by' => $outing->created_by,
                    'created_at' => $this->formatDate($outing->created_at),
                    'updated_at' => $this->formatDate($outing->updated_at),
                    'deleted_at' => $this->formatDate($outing->deleted_at),
                    'territory' => $outing->territory,
                    'captain' => $outing->captain,
                    'auxiliary' => $outing->auxiliary,
                    'host' => $outing->host,
                    'blocks' => $outing->blocks->map(fn ($block) => ['id' => $block->id, 'code' => $block->code])->values(),
                    'record' => $outing->record,
                    'warnings' => $outing->warnings,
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
