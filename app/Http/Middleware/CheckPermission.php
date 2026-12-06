<?php

namespace App\Http\Middleware;

use App\Services\PermissionService;
use Closure;
use Illuminate\Http\Request;

/** Uso en rutas: ->middleware('permission:territories.all') o 'permission:users.all|outings.assign_captain' (cualquiera de los dos). */
class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permissions)
    {
        app(PermissionService::class)->authorize($request->user(), explode('|', $permissions));

        return $next($request);
    }
}
