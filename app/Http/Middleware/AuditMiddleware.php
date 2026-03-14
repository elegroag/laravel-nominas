<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\Auditoria;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\Response;

class AuditMiddleware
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
        $startTime = microtime(true);
        $user = Auth::user();

        // Ejecutar la solicitud
        $response = $next($request);

        // Solo auditar si hay un usuario autenticado
        if ($user) {
            $endTime = microtime(true);
            $executionTime = round(($endTime - $startTime) * 1000, 2); // en milisegundos

            $this->logAudit($request, $response, $user, $executionTime);
        }

        return $response;
    }

    /**
     * Log audit information.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Illuminate\Http\Response  $response
     * @param  \App\Models\Usuario  $user
     * @param  float  $executionTime
     * @return void
     */
    protected function logAudit(Request $request, $response, $user, float $executionTime): void
    {
        try {
            // Determinar la acción basada en el método HTTP y la ruta
            $action = $this->getActionFromRequest($request);
            
            // Obtener información relevante
            $data = $this->getAuditData($request, $response, $action, $executionTime);

            // Crear registro de auditoría
            Auditoria::create([
                'usuario_id' => $user->id,
                'accion' => $action,
                'tabla_afectada' => $this->getAffectedTable($request),
                'registro_id' => $this->getRecordId($request),
                'datos_anteriores' => $data['old_values'],
                'datos_nuevos' => $data['new_values'],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'exitoso' => $response->getStatusCode() < 400,
                'mensaje_error' => $response->getStatusCode() >= 400 ? $response->getContent() : null,
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            // No detener la aplicación si falla la auditoría
            Log::error('Error en auditoría: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'request' => $request->fullUrl(),
                'exception' => $e
            ]);
        }
    }

    /**
     * Get action from request method and route.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string
     */
    protected function getActionFromRequest(Request $request): string
    {
        $method = $request->method();
        $routeName = $request->route()?->getName() ?? 'unknown';

        // Mapear métodos HTTP a acciones
        $actions = [
            'GET' => 'view',
            'POST' => 'create',
            'PUT' => 'update',
            'PATCH' => 'update',
            'DELETE' => 'delete',
        ];

        $action = $actions[$method] ?? 'unknown';

        // Intentar extraer el recurso del nombre de la ruta
        if ($routeName !== 'unknown') {
            $parts = explode('.', $routeName);
            if (count($parts) >= 2) {
                $resource = $parts[0];
                $action = $parts[1] ?? $action;
                return "{$action}_{$resource}";
            }
        }

        return $action;
    }

    /**
     * Get audit data from request and response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Illuminate\Http\Response  $response
     * @param  string  $action
     * @param  float  $executionTime
     * @return array
     */
    protected function getAuditData(Request $request, $response, string $action, float $executionTime): array
    {
        $data = [
            'old_values' => null,
            'new_values' => null,
        ];

        // Para acciones de actualización, intentar capturar cambios
        if (in_array($action, ['update', 'delete']) && method_exists($request, 'route')) {
            $model = $this->getModelFromRequest($request);
            
            if ($model) {
                if ($action === 'update') {
                    // Para actualizaciones, guardar los nuevos valores
                    $data['new_values'] = json_encode([
                        'request_data' => $request->except(['password', 'password_confirmation', '_token', '_method']),
                        'execution_time' => $executionTime,
                    ]);
                } elseif ($action === 'delete') {
                    // Para eliminaciones, guardar los valores anteriores si es posible
                    try {
                        $oldModel = $model::find($request->route('id'));
                        if ($oldModel) {
                            $data['old_values'] = json_encode($oldModel->toArray());
                        }
                    } catch (\Exception $e) {
                        // No es crítico si no se pueden obtener los valores anteriores
                    }
                }
            }
        }

        // Para acciones de creación, guardar los nuevos valores (sin datos sensibles)
        if ($action === 'create') {
            $data['new_values'] = json_encode([
                'request_data' => $request->except(['password', 'password_confirmation', '_token', '_method']),
                'execution_time' => $executionTime,
            ]);
        }

        return $data;
    }

    /**
     * Get affected table from request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function getAffectedTable(Request $request): ?string
    {
        $routeName = $request->route()?->getName();
        
        if (!$routeName) {
            return null;
        }

        // Mapear nombres de rutas a tablas
        $routeToTable = [
            'usuarios' => 'usuario',
            'usuario-roles' => 'usuario_rol',
            'parametrizacion.roles' => 'rol',
            'parametrizacion.modulos' => 'modulo',
            'parametrizacion.menu-items' => 'menu_item',
            'parametrizacion.role-menu-items' => 'rol_menu_item',
        ];

        $parts = explode('.', $routeName);
        $resource = $parts[0] ?? null;

        return $routeToTable[$resource] ?? $resource;
    }

    /**
     * Get record ID from request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return int|null
     */
    protected function getRecordId(Request $request): ?int
    {
        return $request->route('id') ? (int) $request->route('id') : null;
    }

    /**
     * Get model class from request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function getModelFromRequest(Request $request): ?string
    {
        $routeName = $request->route()?->getName();
        
        if (!$routeName) {
            return null;
        }

        // Mapear nombres de rutas a modelos
        $routeToModel = [
            'usuarios' => 'App\\Models\\Usuario',
            'usuario-roles' => 'App\\Models\\UsuarioRol',
            'parametrizacion.roles' => 'App\\Models\\Rol',
            'parametrizacion.modulos' => 'App\\Models\\Modulo',
            'parametrizacion.menu-items' => 'App\\Models\\MenuItem',
            'parametrizacion.role-menu-items' => 'App\\Models\\RolMenuItem',
        ];

        $parts = explode('.', $routeName);
        $resource = $parts[0] ?? null;

        return $routeToModel[$resource] ?? null;
    }
}
