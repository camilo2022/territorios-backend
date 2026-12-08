<?php

namespace App\Http\Resources\NotificationType;

use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Lista de tipos de notificación (all). Los tipos no se auditan: no hay `has_audits`.
 *
 * { "notification_types": [ { id, key, name, description, active, icon, created_at, updated_at,
 *                             recipients: [{type: user|permission|role|rank|assignment, id, label}] } ],
 *   "meta": { "pagination": { total, count, per_page, current_page, total_pages } } }
 */
class NotificationTypeCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'notification_types' => $this->collection->map(function ($type) {
                return [
                    'id' => $type->id,
                    'key' => $type->key,
                    'name' => $type->name,
                    'description' => $type->description,
                    'active' => (bool) $type->active,
                    'icon' => Notification::TYPES[$type->key][1] ?? 'bell',
                    'created_at' => $this->formatDate($type->created_at),
                    'updated_at' => $this->formatDate($type->updated_at),
                    'recipients' => $type->recipientsWithLabels(),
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
