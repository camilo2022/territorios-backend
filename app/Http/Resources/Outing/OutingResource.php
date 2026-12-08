<?php

namespace App\Http\Resources\Outing;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Respuesta de un registro: `data.outing` = objeto con los campos listados abajo.
 * territory {id,congregation_id,number,name,color,center_lat,center_lng,last_worked_at(Y-m-d)} con congregation {id,name}; captain/auxiliary {id,names..,full_name}; host con address/latitude/longitude; blocks [{id,code}]; record {id,outing_id,performed_on,completed}|null; warnings [texto] (territorio trabajado hace pocos dias).
 */
class OutingResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'outing' => [
                'id' => $this->id,
                'scheduled_at' => $this->formatDate($this->scheduled_at),
                'territory_id' => $this->territory_id,
                'captain_id' => $this->captain_id,
                'auxiliary_id' => $this->auxiliary_id,
                'host_person_id' => $this->host_person_id,
                'status' => $this->status,
                'notes' => $this->notes,
                'created_by' => $this->created_by,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'territory' => $this->territory,
                'captain' => $this->captain,
                'auxiliary' => $this->auxiliary,
                'host' => $this->host,
                'blocks' => $this->blocks->map(fn ($block) => ['id' => $block->id, 'code' => $block->code])->values(),
                'record' => $this->record,
                'warnings' => $this->warnings,
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
