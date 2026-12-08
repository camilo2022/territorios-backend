<?php

namespace App\Http\Resources\Assignment;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un registro del catálogo «asignación».
 * Forma: { assignment: { id, item_id, name, description, settings, created_at, updated_at, deleted_at, ranks: [{ id, name }] } }
 */
class AssignmentResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'assignment' => [
                'id' => $this->id,
                'item_id' => $this->item_id,
                'name' => $this->name,
                'description' => $this->description,
                'settings' => $this->settings,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'ranks' => $this->ranks->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values(),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
