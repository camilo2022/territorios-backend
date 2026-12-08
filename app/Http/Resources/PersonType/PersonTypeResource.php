<?php

namespace App\Http\Resources\PersonType;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un registro del catálogo «tipo de persona».
 * Forma: { person_type: { id, item_id, name, description, settings, created_at, updated_at, deleted_at, documentTypes: [{ id, name }] } }
 */
class PersonTypeResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'person_type' => [
                'id' => $this->id,
                'item_id' => $this->item_id,
                'name' => $this->name,
                'description' => $this->description,
                'settings' => $this->settings,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
                'documentTypes' => $this->documentTypes->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values(),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
