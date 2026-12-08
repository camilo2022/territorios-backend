<?php

namespace App\Http\Controllers;

use App\Http\Requests\Notification\NotificationAllRequest;
use App\Http\Requests\Notification\NotificationReadAllRequest;
use App\Http\Requests\Notification\NotificationReadRequest;
use App\Http\Resources\Notification\NotificationCollection;
use App\Http\Resources\Notification\NotificationResource;
use App\Models\Notification;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;

/**
 * Notificaciones del usuario autenticado (pantalla "Eventos" y campana). Cada fila es SUYA: nunca se ven ni se marcan las ajenas.
 */
class NotificationController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(NotificationAllRequest $request)
    {
        try {
            $notifications = Notification::mine($request->user())->with(['type:id,key', 'congregation:id,name'])
                ->when($request->filled('congregation_id'), function ($query) use ($request) {
                    return $query->where('congregation_id', $request->integer('congregation_id'));
                })
                ->when($request->boolean('only_unread'), function ($query) {
                    return $query->whereNull('read_at');
                })
                ->latest('created_at')->latest('id');

            $notifications = $notifications->paginate($request->integer('per_page', 30));

            return $this->successResponse(
                new NotificationCollection($notifications),
                $this->getMessage('Success'),
                200
            );
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    /** Marca como leída UNA notificación del usuario. */
    public function read(NotificationReadRequest $request, $id)
    {
        try {
            $notification = Notification::mine($request->user())->with(['type:id,key', 'congregation:id,name'])->findOrFail($id);
            if (! $notification->read_at) {
                $notification->read_at = now();
                $notification->save();
            }

            return $this->successResponse(
                new NotificationResource($notification),
                'Notificación marcada como leída.',
                200
            );
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    /** Marca como leídas todas las del usuario (la campana deja de mostrar el contador). */
    public function readAll(NotificationReadAllRequest $request)
    {
        try {
            Notification::mine($request->user())->whereNull('read_at')->update(['read_at' => now()]);

            return $this->successResponse(
                ['unread' => 0],
                'Notificaciones marcadas como leídas.',
                200
            );
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }
}
