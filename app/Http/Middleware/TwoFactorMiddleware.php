<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TwoFactorMiddleware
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

        if (!$user) {
            return $next($request);
        }

        // Verificar si el usuario tiene 2FA habilitado
        if (!$this->hasTwoFactorEnabled($user)) {
            return $next($request);
        }

        // Verificar si ya se ha completado la verificación 2FA en esta sesión
        if ($this->isTwoFactorVerified($request)) {
            return $next($request);
        }

        // Redirigir a la verificación 2FA
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Se requiere verificación de dos factores',
                'error' => 'Two factor authentication required',
                'requires_2fa' => true
            ], 401);
        }

        // Evitar bucle de redirección
        if (!$request->routeIs('2fa.*')) {
            return redirect()->route('2fa.verify')
                ->with('info', 'Por favor, completa la verificación de dos factores.');
        }

        return $next($request);
    }

    /**
     * Check if user has two-factor authentication enabled.
     *
     * @param  \App\Models\Usuario  $user
     * @return bool
     */
    protected function hasTwoFactorEnabled($user): bool
    {
        // Verificar si el usuario tiene 2FA configurado
        // Esto depende de la implementación específica de 2FA
        return $user->two_factor_secret || $user->two_factor_confirmed_at;
    }

    /**
     * Check if two-factor authentication has been verified in current session.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function isTwoFactorVerified(Request $request): bool
    {
        return $request->session()->has('2fa_verified') && 
               $request->session()->get('2fa_verified') === true;
    }
}
