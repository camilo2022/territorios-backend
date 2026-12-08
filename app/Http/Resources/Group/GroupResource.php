<?php

namespace App\Http\Resources\Group;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un grupo: `data.group` con los campos de `data.groups[]` (sin has_audits) y además people [{id, full_name}] (miembros ordenados por nombre).
 */
class GroupResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'group' => [
                'id' => $this->id,
                'congregation_id' => $this->congregation_id,
                'number' => $this->number,
                'name' => $this->name,
                'captain_id' => $this->captain_id,
                'assistant_id' => $this->assistant_id,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'congregation' => $this->congregation,
                'captain' => $this->captain,
                'assistant' => $this->assistant,
                'people' => $this->people()->orderBy('first_name')->get(['people.id', 'first_name', 'middle_name', 'last_name', 'second_last_name'])->map(fn ($p) => ['id' => $p->id, 'full_name' => $p->full_name])->values(),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
