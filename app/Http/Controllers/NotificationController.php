<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use App\Support\Congregations;
use App\Traits\ApiResponser;
use Illuminate\Http\Request;

/**
 * Notificaciones (pantalla "Eventos" y campana): lista cronológica de lo que pasa en las congregaciones del usuario
 * (territorio trabajado, salida programada, territorio asignado a una salida, barrios asignados, congregación creada/editada).
 */
class NotificationController extends Controller
{
    use ApiResponser;

    public function all(Request $request)
    {
        try {
            $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:100'], 'congregation_id' => ['nullable', 'integer']]);
            $page = Notification::with(['user:id,name', 'congregation:id,name'])
                ->when($request->filled('congregation_id'), fn ($q) => $q->where('congregation_id', $request->integer('congregation_id')))
                ->latest('created_at')->latest('id')
                ->paginate($request->integer('per_page', 30));
            $readAt = $request->user()->notifications_read_at;

            return $this->successResponse($this->paginated($page, fn (Notification $n) => [
                'id' => $n->id, 'type' => $n->type, 'title' => $n->title, 'message' => $n->message,
                'icon' => Notification::TYPES[$n->type][1] ?? 'bell', 'tone' => Notification::TYPES[$n->type][2] ?? 'gray',
                'user' => $n->user?->name, 'congregation' => $n->congregation?->name,
                'subject_type' => $n->subject_type, 'subject_id' => $n->subject_id, 'data' => $n->data,
                'created_at' => $n->created_at?->format('Y-m-d H:i:s'),
                'unread' => ! $readAt || $n->created_at > $readAt,
            ]) + ['unread' => self::unreadFor($request->user())]);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** Marca todo como leído (la campana deja de mostrar el contador). */
    public function read(Request $request)
    {
        $request->user()->forceFill(['notifications_read_at' => now()])->save();

        return $this->successResponse(['unread' => 0], 'Notificaciones marcadas como leídas.');
    }

    public static function unreadFor(User $user): int
    {
        $ids = Congregations::ids($user);

        return Notification::withoutGlobalScopes()
            ->when($ids, fn ($q) => $q->whereIn('congregation_id', $ids))
            ->when($user->notifications_read_at, fn ($q, $at) => $q->where('created_at', '>', $at))
            ->count();
    }
}
