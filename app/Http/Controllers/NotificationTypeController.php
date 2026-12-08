<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotificationType\NotificationTypeAllRequest;
use App\Http\Requests\NotificationType\NotificationTypeFindRequest;
use App\Http\Requests\NotificationType\NotificationTypeUpdateRequest;
use App\Http\Resources\NotificationType\NotificationTypeCollection;
use App\Http\Resources\NotificationType\NotificationTypeResource;
use App\Models\NotificationType;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Facades\DB;

/** Tipos de notificación: activar/desactivar y elegir los destinatarios de cada uno (como los eventos de kanri). */
class NotificationTypeController extends Controller
{
    use ApiMessage, ApiResponser;

    /** Los tipos los siembra NotificationTypesSeeder (uno por llave de Notification::TYPES). */
    public function all(NotificationTypeAllRequest $request)
    {
        try {
            $notification_types = NotificationType::with(['recipients'])
                ->when($request->filled('search'), function ($query) use ($request) {
                    return $query->search($request->input('search'));
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $notification_types = $notification_types->paginate($request->integer('per_page', max($notification_types->count(), 1)));

            return $this->successResponse(
                new NotificationTypeCollection($notification_types),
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

    public function find(NotificationTypeFindRequest $request, $id)
    {
        try {
            $notification_type = NotificationType::with(['recipients'])->findOrFail($id);

            return $this->successResponse(
                new NotificationTypeResource($notification_type),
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

    public function update(NotificationTypeUpdateRequest $request, $id)
    {
        try {
            $notification_type = NotificationType::findOrFail($id);

            DB::transaction(function () use ($request, $notification_type) {
                if ($request->has('active')) {
                    $notification_type->active = $request->boolean('active');
                    $notification_type->save();
                }
                if ($request->has('recipients')) {
                    $notification_type->recipients()->delete();
                    foreach (collect($request->input('recipients') ?? [])->unique(fn ($r) => $r['type'].':'.$r['id']) as $recipient) {
                        $notification_type->recipients()->create(['recipient_type' => $recipient['type'], 'recipient_id' => $recipient['id']]);
                    }
                }
            });

            return $this->successResponse(
                new NotificationTypeResource($notification_type->load('recipients')),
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
}
