<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ApiRateLimit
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
        // Determinar el límite de rate basado en el tipo de solicitud
        $key = $this->resolveRequestSignature($request);
        $maxAttempts = $this->getMaxAttempts($request);
        $decayMinutes = $this->getDecayMinutes($request);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return $this->buildResponse($key, $maxAttempts);
        }

        RateLimiter::hit($key, $decayMinutes * 60);

        $response = $next($request);

        // Agregar headers de rate limiting
        $response->headers->set('X-RateLimit-Limit', $maxAttempts);
        $response->headers->set('X-RateLimit-Remaining', max(0, $maxAttempts - RateLimiter::attempts($key)));

        return $response;
    }

    /**
     * Resolve request signature.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string
     */
    protected function resolveRequestSignature(Request $request): string
    {
        // Usar IP + User Agent para solicitudes anónimas
        // O User ID para usuarios autenticados
        if (auth()->check()) {
            return 'api:' . auth()->id() . ':' . $request->route()?->getName() ?? 'unknown';
        }

        return 'api:' . $request->ip() . ':' . $request->route()?->getName() ?? 'unknown';
    }

    /**
     * Get max attempts based on request type.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return int
     */
    protected function getMaxAttempts(Request $request): int
    {
        // Límites diferentes según el tipo de solicitud y usuario
        if (auth()->check()) {
            $user = auth()->user();
            
            // Administradores tienen límites más altos
            if ($user->rol && $user->rol->esAdmin()) {
                return 1000; // 1000 solicitudes por hora para admins
            }
            
            return 500; // 500 solicitudes por hora para usuarios regulares
        }

        // Solicitudes anónimas tienen límites más bajos
        return $this->getAnonymousRateLimit($request);
    }

    /**
     * Get rate limit for anonymous requests.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return int
     */
    protected function getAnonymousRateLimit(Request $request): int
    {
        $routeName = $request->route()?->getName() ?? '';

        // Límites específicos para rutas críticas
        $criticalRoutes = [
            'login' => 5,      // 5 intentos de login por hora
            'register' => 3,   // 3 registros por hora
            'password.reset' => 3, // 3 reseteos por hora
        ];

        foreach ($criticalRoutes as $route => $limit) {
            if (str_contains($routeName, $route)) {
                return $limit;
            }
        }

        // Límite general para API anónima
        return 60; // 60 solicitudes por hora
    }

    /**
     * Get decay minutes based on request type.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return int
     */
    protected function getDecayMinutes(Request $request): int
    {
        $routeName = $request->route()?->getName() ?? '';

        // Ventanas de tiempo más cortas para rutas críticas
        $criticalRoutes = ['login', 'register', 'password.reset'];

        foreach ($criticalRoutes as $route) {
            if (str_contains($routeName, $route)) {
                return 15; // 15 minutos para rutas críticas
            }
        }

        return 60; // 1 hora para el resto
    }

    /**
     * Create a 'too many attempts' response.
     *
     * @param  string  $key
     * @param  int  $maxAttempts
     * @return \Illuminate\Http\Response
     */
    protected function buildResponse(string $key, int $maxAttempts): Response
    {
        $seconds = RateLimiter::availableIn($key);

        return response()->json([
            'message' => 'Demasiadas solicitudes. Por favor, intenta nuevamente más tarde.',
            'error' => 'Too Many Requests',
            'retry_after' => $seconds,
            'limit' => $maxAttempts,
        ], 429)->header('Retry-After', $seconds);
    }
}
