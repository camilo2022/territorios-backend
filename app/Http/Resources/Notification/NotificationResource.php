<?php

namespace App\Http\Resources\Notification;

use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una notificación del usuario autenticado (read):
 *
 * { "notification": { id, type (llave del tipo), title, message, icon, tone, congregation_id, congregation (nombre) | null,
 *                     path, model_type, model_id, read_at, created_at },
 *   "unread": <notificaciones sin leer del usuario> }
 */
class NotificationResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'notification' => [
                'id' => $this->id,
                'type' => $this->type?->key,
                'title' => $this->title,
                'message' => $this->message,
                'icon' => Notification::TYPES[$this->type?->key][1] ?? 'bell',
                'tone' => Notification::TYPES[$this->type?->key][2] ?? 'gray',
                'congregation_id' => $this->congregation_id,
                'congregation' => $this->congregation?->name,
                'path' => $this->path,
                'model_type' => $this->model_type,
                'model_id' => $this->model_id,
                'read_at' => $this->formatDate($this->read_at),
                'created_at' => $this->formatDate($this->created_at),
            ],
            'unread' => Notification::unreadFor($request->user()),
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
