<?php

namespace App\Http\Resources\Gender;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un registro del catálogo «sexo».
 * Forma: { gender: { id, item_id, name, description, settings, created_at, updated_at, deleted_at } }
 */
class GenderResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'gender' => [
                'id' => $this->id,
                'item_id' => $this->item_id,
                'name' => $this->name,
                'description' => $this->description,
                'settings' => $this->settings,
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'deleted_at' => $this->formatDate($this->deleted_at),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
