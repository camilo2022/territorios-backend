<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\User;
use App\Services\PermissionService;
use App\Traits\ApiResponser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    use ApiResponser;

    public function login(Request $request)
    {
        $request->validate(['username' => ['required', 'string'], 'password' => ['required', 'string']], [], ['username' => 'Usuario', 'password' => 'Contraseña']);

        $username = ltrim(trim($request->input('username')), '@');
        $key = 'login:'.strtolower($username).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return $this->errorResponse(['message' => "Demasiados intentos. Inténtalo de nuevo en {$seconds} segundos."], 429)->header('Retry-After', $seconds);
        }

        $user = User::where('username', $username)->orWhere('email', $username)->first();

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
            'Autenticación exitosa'
        );
    }

    /** Usuario + permisos + menú, para armar la app según lo que puede hacer. */
    public function user(Request $request)
    {
        return $this->successResponse($this->session($request->user()), 'Usuario obtenido');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, 'Cierre de sesión exitoso');
    }

    private function session(User $user): array
    {
        $permissions = app(PermissionService::class)->names($user);
        $user->load('roles:id,name,title', 'congregations.city.department.country');
        $user->makeHidden('permissions');

        $navegation = Module::with(['submodules' => fn ($q) => $q->whereHas('permission', fn ($p) => $p->whereIn('name', $permissions))->with('permission:id,name')])
            ->whereHas('submodules', fn ($q) => $q->whereHas('permission', fn ($p) => $p->whereIn('name', $permissions)))
            ->orderBy('sort_order')->get();

        // Sin congregaciones = administración global (ve todas). Con varias, la app deja escoger la activa.
        return ['user' => $user, 'permissions' => $permissions, 'navegation' => $navegation,
            'congregations' => $user->congregations, 'is_global' => $user->congregations->isEmpty(),
            'unread_notifications' => \App\Http\Controllers\NotificationController::unreadFor($user)];
    }
}
