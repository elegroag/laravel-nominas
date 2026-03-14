<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Closure;
use Symfony\Component\HttpFoundation\Response;

class Authenticate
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
        if (!Auth::check()) {
            // Si la solicitud es una API, retornar JSON
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'No autenticado',
                    'error' => 'Unauthenticated'
                ], 401);
            }

            // Si es una solicitud web, redirigir al login
            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->route('login');
        }

        // Verificar si el usuario está activo
        $user = Auth::user();
        if ($user && !$user->activo) {
            // Cerrar sesión del usuario inactivo
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Redirigir con mensaje de error
            return redirect()->route('login')
                ->with('error', 'Tu cuenta ha sido desactivada. Contacta al administrador.');
        }

        // Actualizar último acceso del usuario
        if ($user && $user->ultimo_acceso !== now()->format('Y-m-d H:i:s')) {
            $user->update(['ultimo_acceso' => now()]);
        }

        return $next($request);
    }
}
