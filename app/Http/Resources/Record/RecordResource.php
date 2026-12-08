<?php

namespace App\Http\Resources\Record;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Respuesta de un registro: `data.record` = objeto con los campos listados abajo.
 * territory {id,number,name,color}; captain {id,names..,full_name}; blocks [{id,preaching_record_id,block_id,status,note,block:{id,code}}].
 */
class RecordResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'record' => [
                'id' => $this->id,
                'client_uuid' => $this->client_uuid,
                'outing_id' => $this->outing_id,
                'territory_id' => $this->territory_id,
                'captain_id' => $this->captain_id,
                'cycle_id' => $this->cycle_id,
                'performed_on' => $this->performed_on?->format('Y-m-d'),
                'completed' => $this->completed,
                'participants' => $this->participants,
                'duration_minutes' => $this->duration_minutes,
                'observations' => $this->observations,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'territory' => $this->territory,
                'captain' => $this->captain,
                'blocks' => $this->blocks,
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
