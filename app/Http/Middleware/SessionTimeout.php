<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\Response;

class SessionTimeout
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

        // Configuración de timeout (en minutos)
        $timeout = config('session.lifetime', 120); // 2 horas por defecto
        $warningTime = $timeout - 5; // Mostrar advertencia 5 minutos antes

        // Obtener última actividad del usuario
        $lastActivity = Cache::get('user_activity_' . $user->id);
        
        if (!$lastActivity) {
            // Primera actividad, registrarla
            Cache::put('user_activity_' . $user->id, now(), $timeout * 60);
            return $next($request);
        }

        $lastActivity = Carbon::parse($lastActivity);
        $now = now();
        $minutesSinceLastActivity = $now->diffInMinutes($lastActivity);

        // Verificar si la sesión ha expirado
        if ($minutesSinceLastActivity >= $timeout) {
            // Cerrar sesión por timeout
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            
            // Limpiar cache de actividad
            Cache::forget('user_activity_' . $user->id);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Sesión expirada por inactividad',
                    'error' => 'Session expired',
                    'timeout' => true
                ], 401);
            }

            return redirect()->route('login')
                ->with('warning', 'Tu sesión ha expirado por inactividad. Por favor, inicia sesión nuevamente.');
        }

        // Verificar si se debe mostrar advertencia de timeout
        if ($minutesSinceLastActivity >= $warningTime && !$request->session()->has('timeout_warning_shown')) {
            $request->session()->flash('timeout_warning', true);
            $request->session()->flash('timeout_minutes', $timeout - $minutesSinceLastActivity);
        }

        // Actualizar última actividad
        Cache::put('user_activity_' . $user->id, now(), $timeout * 60);

        return $next($request);
    }
}
