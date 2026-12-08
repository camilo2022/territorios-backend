<?php

namespace App\Http\Resources\Audit;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un registro del historial de cambios (laravel-auditing):
 *
 * { "audit": { id, event, model (nombre corto del modelo), model_id, user (nombre) | null, ip_address,
 *              old_values, new_values, created_at } }
 */
class AuditResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'audit' => [
                'id' => $this->id,
                'event' => $this->event,
                'model' => class_basename($this->auditable_type),
                'model_id' => $this->auditable_id,
                'user' => $this->user?->name,
                'ip_address' => $this->ip_address,
                'old_values' => $this->old_values,
                'new_values' => $this->new_values,
                'created_at' => $this->formatDate($this->created_at),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
