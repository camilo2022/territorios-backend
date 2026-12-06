<?php

namespace App\Services;

use App\Models\Permission;
use App\Traits\ApiResponser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Exceptions\HttpResponseException;

class PermissionService
{
    use ApiResponser;

    /** Permisos efectivos del usuario (directos y los que le dan sus roles), por nombre. */
    public function names(Authenticatable $user): array
    {
        return $user->getAllPermissions()->pluck('name')->unique()->values()->all();
    }

    /** Pasa si el usuario tiene AL MENOS UNO de los permisos; si no, responde 403 con los títulos de lo que faltaba. */
    public function authorize(?Authenticatable $user, array $permissions): bool
    {
        if ($user && $user->active && count(array_intersect($this->names($user), $permissions))) {
            return true;
        }

        $titles = Permission::whereIn('name', $permissions)->pluck('title')->join(', ');
        $message = "No está autorizado para realizar esta acción. No cuentas con ninguno de los permisos: {$titles}. Contacte al administrador para obtener asistencia o solicitar autorización.";

        throw new HttpResponseException($this->errorResponse(['message' => $message], 403));
    }
}
