<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponser;
use Illuminate\Http\Request;
use OwenIt\Auditing\Models\Audit;

/** Historial de cambios (laravel-auditing): por registro (/{modelo}/audit/{id}) y global (/audits/all). */
class AuditController extends Controller
{
    use ApiResponser;

    public function all(Request $request, $id, string $model)
    {
        try {
            $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:200']]);
            $audits = Audit::with('user')->where('auditable_type', (new $model)->getMorphClass())->where('auditable_id', $id)
                ->latest('id')->paginate($request->integer('per_page', 30));

            return $this->successResponse($this->paginated($audits, fn ($a) => $this->shape($a)));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function index(Request $request)
    {
        try {
            $request->validate([
                'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
                'event' => ['nullable', 'in:created,updated,deleted,restored'],
                'type' => ['nullable', 'string'],
            ]);
            $audits = Audit::with('user')
                ->when($request->filled('event'), fn ($q) => $q->where('event', $request->input('event')))
                ->when($request->filled('type'), fn ($q) => $q->where('auditable_type', 'LIKE', '%'.str_replace('%', '', $request->input('type'))))
                ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->input('user_id')))
                ->latest('id')->paginate($request->integer('per_page', 30));

            return $this->successResponse($this->paginated($audits, fn ($a) => $this->shape($a)));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    private function shape(Audit $a): array
    {
        return [
            'id' => $a->id, 'event' => $a->event, 'model' => class_basename($a->auditable_type), 'model_id' => $a->auditable_id,
            'user' => $a->user?->name, 'ip_address' => $a->ip_address,
            'old_values' => $a->old_values, 'new_values' => $a->new_values, 'created_at' => $a->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
