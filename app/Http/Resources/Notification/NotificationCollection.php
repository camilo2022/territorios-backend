<?php

namespace App\Http\Resources\Notification;

use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Mis notificaciones (all; filtros congregation_id y only_unread). Las notificaciones no se auditan: no hay `has_audits`.
 *
 * { "notifications": [ { id, type (llave del tipo), title, message, icon, tone, congregation_id, congregation (nombre) | null,
 *                        path, model_type, model_id, read_at, created_at } ],
 *   "unread": <notificaciones sin leer del usuario>,
 *   "meta": { "pagination": { total, count, per_page, current_page, total_pages } } }
 */
class NotificationCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'notifications' => $this->collection->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'type' => $notification->type?->key,
                    'title' => $notification->title,
                    'message' => $notification->message,
                    'icon' => Notification::TYPES[$notification->type?->key][1] ?? 'bell',
                    'tone' => Notification::TYPES[$notification->type?->key][2] ?? 'gray',
                    'congregation_id' => $notification->congregation_id,
                    'congregation' => $notification->congregation?->name,
                    'path' => $notification->path,
                    'model_type' => $notification->model_type,
                    'model_id' => $notification->model_id,
                    'read_at' => $this->formatDate($notification->read_at),
                    'created_at' => $this->formatDate($notification->created_at),
                ];
            }),
            'unread' => Notification::unreadFor($request->user()),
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
