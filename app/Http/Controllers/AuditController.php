<?php

namespace App\Http\Controllers;

use App\Http\Requests\Audit\AuditAllRequest;
use App\Http\Requests\Audit\AuditFindRequest;
use App\Http\Resources\Audit\AuditCollection;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use OwenIt\Auditing\Models\Audit;

/** Historial de cambios (laravel-auditing): por registro (/{modelo}/audit/{id}) y global (/audits/all). */
class AuditController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(AuditFindRequest $request, $id, string $model)
    {
        try {
            $audits = Audit::with('user')->where('auditable_type', (new $model)->getMorphClass())->where('auditable_id', $id)
                ->latest('id');

            $audits = $audits->paginate($request->integer('per_page', 30));

            return $this->successResponse(
                new AuditCollection($audits),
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

    public function index(AuditAllRequest $request)
    {
        try {
            $audits = Audit::with('user')
                ->when($request->filled('event'), fn ($q) => $q->where('event', $request->input('event')))
                ->when($request->filled('type'), fn ($q) => $q->where('auditable_type', 'LIKE', '%'.str_replace('%', '', $request->input('type'))))
                ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->input('user_id')))
                ->latest('id');

            $audits = $audits->paginate($request->integer('per_page', 30));

            return $this->successResponse(
                new AuditCollection($audits),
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
