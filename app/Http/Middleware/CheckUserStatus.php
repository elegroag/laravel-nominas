<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckUserStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Verificar si el usuario existe y está activo
        if (!$user || !$user->activo) {
            // Cerrar sesión del usuario inactivo
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Redirigir con mensaje de error
            return redirect()->route('login')
                ->with('error', 'Tu cuenta ha sido desactivada. Contacta al administrador.');
        }

        // Verificar si la contraseña necesita ser cambiada (opcional)
        // Esto puede ser útil para políticas de cambio de contraseña periódico
        if ($this->shouldForcePasswordChange($user)) {
            return redirect()->route('profile.change-password')
                ->with('warning', 'Debes cambiar tu contraseña por seguridad.');
        }

        return $next($request);
    }

    /**
     * Determinar si se debe forzar el cambio de contraseña.
     *
     * @param  \App\Models\Usuario  $user
     * @return bool
     */
    protected function shouldForcePasswordChange($user): bool
    {
        // Lógica para forzar cambio de contraseña
        // Por ejemplo: si la contraseña no ha sido cambiada en los últimos 90 días
        $lastPasswordChange = $user->password_updated_at ?? $user->created_at;
        $daysSinceChange = now()->diffInDays($lastPasswordChange);

        return $daysSinceChange > 90;
    }
}
