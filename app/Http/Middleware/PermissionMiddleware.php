<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $permission
     * @param  string|null  $module
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, string $permission, ?string $module = null): Response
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

        // Verificar si el usuario tiene el permiso requerido
        if (!$this->hasPermission($user, $permission, $module)) {
            return $this->unauthorizedResponse($request, 'No tienes permiso para realizar esta acción');
        }

        return $next($request);
    }

    /**
     * Check if user has the specified permission.
     *
     * @param  \App\Models\Usuario  $user
     * @param  string  $permission
     * @param  string|null  $module
     * @return bool
     */
    protected function hasPermission($user, string $permission, ?string $module = null): bool
    {
        // Los administradores tienen todos los permisos
        if ($this->isAdmin($user)) {
            return true;
        }

        // Si no se especifica módulo, verificar si tiene el permiso en cualquier módulo
        if (!$module) {
            return $user->usuarioRoles()
                ->where($permission, true)
                ->exists();
        }

        // Buscar el permiso específico en el módulo solicitado
        return $user->usuarioRoles()
            ->whereHas('menuItem.modulo', function ($query) use ($module) {
                $query->where('nombre', $module);
            })
            ->where($permission, true)
            ->exists();
    }

    /**
     * Check if user is an administrator.
     *
     * @param  \App\Models\Usuario  $user
     * @return bool
     */
    protected function isAdmin($user): bool
    {
        // Verificar rol principal
        if ($user->rol && $user->rol->esAdmin()) {
            return true;
        }

        // Verificar roles asignados
        foreach ($user->usuarioRoles as $usuarioRol) {
            if ($usuarioRol->rol->esAdmin()) {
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
                'error' => 'Forbidden'
            ], 403);
        }

        // Redirigir al dashboard con mensaje de error
        return redirect()->route('dashboard')
            ->with('error', $message);
    }
}
