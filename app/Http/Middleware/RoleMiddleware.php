<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  ...$roles
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::user();

        if (!$user) {
            return $this->unauthorizedResponse($request, 'No autenticado');
        }

        // Verificar si el usuario está activo
        if (!$user->activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Tu cuenta ha sido desactivada.');
        }

        // Si no se especifican roles, solo verificar autenticación
        if (empty($roles)) {
            return $next($request);
        }

        // Verificar si el usuario tiene alguno de los roles requeridos
        if (!$this->hasAnyRole($user, $roles)) {
            return $this->unauthorizedResponse($request, 'No tienes los permisos necesarios');
        }

        return $next($request);
    }

    /**
     * Check if user has any of the specified roles.
     *
     * @param  \App\Models\Usuario  $user
     * @param  array  $roles
     * @return bool
     */
    protected function hasAnyRole($user, array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($user, $role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has a specific role.
     *
     * @param  \App\Models\Usuario  $user
     * @param  string  $role
     * @return bool
     */
    protected function hasRole($user, string $role): bool
    {
        // Verificar rol principal
        if ($user->rol && $user->rol->codigo === $role) {
            return true;
        }

        // Verificar roles asignados por módulo
        foreach ($user->usuarioRoles as $usuarioRol) {
            if ($usuarioRol->rol->codigo === $role) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return unauthorized response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $message
     * @return \Illuminate\Http\Response
     */
    protected function unauthorizedResponse(Request $request, string $message): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => $message,
                'error' => 'Unauthorized'
            ], 403);
        }

        // Redirigir al dashboard con mensaje de error
        return redirect()->route('dashboard')
            ->with('error', $message);
    }
}
