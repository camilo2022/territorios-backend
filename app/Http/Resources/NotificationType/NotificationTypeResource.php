<?php

namespace App\Http\Resources\NotificationType;

use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un tipo de notificación (find, update). Sin destinatarios le llega a todos.
 *
 * { "notification_type": { id, key, name, description, active, icon, created_at, updated_at,
 *                          recipients: [{type: user|permission|role|rank|assignment, id, label}] } }
 */
class NotificationTypeResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'notification_type' => [
                'id' => $this->id,
                'key' => $this->key,
                'name' => $this->name,
                'description' => $this->description,
                'active' => (bool) $this->active,
                'icon' => Notification::TYPES[$this->key][1] ?? 'bell',
                'created_at' => $this->formatDate($this->created_at),
                'updated_at' => $this->formatDate($this->updated_at),
                'recipients' => $this->recipientsWithLabels(),
            ]
        ];
    }

    protected function formatDate($date)
    {
        return $date ? Carbon::parse($date)->format('Y-m-d H:i:s') : null;
    }
}
