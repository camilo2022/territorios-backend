<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\User\UserResource;
use App\Models\Module;
use App\Models\Notification;
use App\Models\User;
use App\Services\PermissionService;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    use ApiMessage, ApiResponser;

    public function login(LoginRequest $request)
    {
        $username = ltrim(trim($request->input('username')), '@');
        $key = 'login:'.strtolower($username).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return $this->errorResponse(['message' => "Demasiados intentos. Inténtalo de nuevo en {$seconds} segundos."], 429)->header('Retry-After', $seconds);
        }

        try {
            $user = User::where('username', $username)->orWhereHas('person', fn ($p) => $p->where('email', $username))->first();

            if (! $user || ! Hash::check($request->input('password'), $user->password)) {
                RateLimiter::hit($key, 60);

                return $this->errorResponse(['message' => 'Usuario o contraseña incorrectos. Verifica tus datos e inténtalo de nuevo.'], 422);
            }
            if (! $user->active) {
                return $this->errorResponse(['message' => 'Tu usuario está desactivado. Contacta al administrador.'], 403);
            }

            RateLimiter::clear($key);

            return $this->successResponse(
                $this->session($user) + ['token' => $user->createToken('auth_token')->plainTextToken],
                'Autenticación exitosa',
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

    /** Usuario + permisos + menú, para armar la app según lo que puede hacer. */
    public function user(Request $request)
    {
        try {
            return $this->successResponse(
                $this->session($request->user()),
                'Usuario obtenido',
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

    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();

            return $this->successResponse(null, 'Cierre de sesión exitoso', 200);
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

    /**
     * { user: {...UserResource con roles y congregaciones}, permissions: [nombres], navegation: [módulos con submódulos],
     *   congregations: [congregaciones con ciudad, departamento y país], is_global, unread_notifications }
     */
    private function session(User $user): array
    {
        $permissions = app(PermissionService::class)->names($user);
        $user->load('roles:id,name,title', 'congregations.city.department.country');
        $user->unsetRelation('permissions'); // los permisos van aparte, como lista de nombres

        $navegation = Module::with(['submodules' => fn ($q) => $q->whereHas('permission', fn ($p) => $p->whereIn('name', $permissions))->with('permission:id,name')])
            ->whereHas('submodules', fn ($q) => $q->whereHas('permission', fn ($p) => $p->whereIn('name', $permissions)))
            ->orderBy('sort_order')->get();

        // Sin congregaciones = administración global (ve todas). Con varias, la app deja escoger la activa.
        return (new UserResource($user))->resolve() + [
            'permissions' => $permissions,
            'navegation' => $navegation,
            'congregations' => $user->congregations,
            'is_global' => $user->congregations->isEmpty(),
            'unread_notifications' => Notification::unreadFor($user),
        ];
    }
}
