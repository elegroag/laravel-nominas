<?php

namespace App\Http\Controllers;

use App\Exceptions\ParametroException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Exception;

class ParametroErrorController extends Controller
{
    /**
     * Handle parameter exceptions globally.
     */
    public function handle(ParametroException $exception, Request $request): JsonResponse|RedirectResponse|Response
    {
        // Log the exception if not already logged
        if (!$exception->shouldLog) {
            $this->logException($exception, $request);
        }

        // API requests
        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->handleApiError($exception, $request);
        }

        // Web requests
        return $this->handleWebError($exception, $request);
    }

    /**
     * Handle API errors with detailed information.
     */
    protected function handleApiError(ParametroException $exception, Request $request): JsonResponse
    {
        $errorData = $exception->getErrorDetails();
        
        // Add request context for debugging
        $errorData['request'] = [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'user_id' => auth()->id(),
            'ip_address' => $request->ip(),
        ];

        // Add suggestions for common errors
        $errorData['suggestions'] = $this->getErrorSuggestions($exception);

        return response()->json($errorData, $exception->getHttpStatus());
    }

    /**
     * Handle web errors with user-friendly messages.
     */
    protected function handleWebError(ParametroException $exception, Request $request): RedirectResponse|Response
    {
        $message = $exception->getUserFriendlyMessage();
        
        // Add context to session for debugging
        session()->flash('error_context', [
            'error_code' => $exception->getErrorCode(),
            'timestamp' => now()->toISOString(),
            'request_url' => $request->fullUrl(),
        ]);

        // For specific error types, redirect to appropriate pages
        return match ($exception->getErrorCode()) {
            ParametroException::ERROR_PERMISO => $this->handlePermissionError($exception, $request),
            ParametroException::ERROR_DEPENDENCIAS => $this->handleDependencyError($exception, $request),
            default => $this->handleGenericError($exception, $request),
        };
    }

    /**
     * Handle permission errors.
     */
    protected function handlePermissionError(ParametroException $exception, Request $request): RedirectResponse
    {
        // Redirect to dashboard with permission error
        return redirect()
            ->route('dashboard')
            ->with('error', $exception->getUserFriendlyMessage());
    }

    /**
     * Handle dependency errors.
     */
    protected function handleDependencyError(ParametroException $exception, Request $request): RedirectResponse
    {
        // Redirect back with dependency information
        return redirect()
            ->back()
            ->with('error', $exception->getUserFriendlyMessage())
            ->with('dependency_info', $exception->getContext());
    }

    /**
     * Handle generic errors.
     */
    protected function handleGenericError(ParametroException $exception, Request $request): RedirectResponse
    {
        return redirect()
            ->back()
            ->withInput()
            ->with('error', $exception->getUserFriendlyMessage());
    }

    /**
     * Get error suggestions for API responses.
     */
    protected function getErrorSuggestions(ParametroException $exception): array
    {
        return match ($exception->getErrorCode()) {
            ParametroException::ERROR_VALIDACION => [
                'Verifica que todos los campos obligatorios estén completos',
                'Asegúrate de que los valores estén en los rangos permitidos',
                'Revisa el formato de las fechas',
            ],
            ParametroException::ERROR_UNICIDAD => [
                'Verifica que no exista un parámetro con la misma clave y vigencia',
                'Considera usar una vigencia diferente',
                'Revisa el histórico de parámetros existentes',
            ],
            ParametroException::ERROR_VIGENCIA => [
                'La fecha de inicio debe ser anterior a la fecha de fin',
                'Las fechas deben estar dentro de los rangos permitidos',
                'La vigencia debe ser de al menos 1 día',
            ],
            ParametroException::ERROR_NEGOCIO => [
                'Verifica las reglas específicas para el tipo de parámetro',
                'Revisa los valores mínimos y máximos permitidos',
                'Confirma que el cambio sea permitido por las reglas de negocio',
            ],
            ParametroException::ERROR_DEPENDENCIAS => [
                'Elimina las dependencias antes de continuar',
                'Verifica qué otros registros dependen de este parámetro',
                'Considera desactivar en lugar de eliminar',
            ],
            ParametroException::ERROR_PERMISO => [
                'Contacta al administrador para obtener los permisos necesarios',
                'Verifica tu rol y asignaciones de permisos',
                'Solicita los permisos apropiados para esta acción',
            ],
            default => [
                'Intenta nuevamente más tarde',
                'Contacta al administrador si el problema persiste',
                'Revisa los datos enviados',
            ],
        };
    }

    /**
     * Log exception with additional context.
     */
    protected function logException(ParametroException $exception, Request $request): void
    {
        Log::error('ParametroException handled', [
            'error_code' => $exception->getErrorCode(),
            'message' => $exception->getMessage(),
            'context' => $exception->getContext(),
            'http_status' => $exception->getHttpStatus(),
            'request' => [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'user_id' => auth()->id(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ],
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Handle general exceptions and convert to ParametroException when appropriate.
     */
    public function handleGeneralException(Exception $exception, Request $request): JsonResponse|RedirectResponse|Response
    {
        // Convert common exceptions to ParametroException
        if ($this->shouldConvertToParametroException($exception)) {
            $parametroException = $this->convertToParametroException($exception);
            return $this->handle($parametroException, $request);
        }

        // Handle other exceptions
        return $this->handleGenericException($exception, $request);
    }

    /**
     * Check if exception should be converted to ParametroException.
     */
    protected function shouldConvertToParametroException(Exception $exception): bool
    {
        return $exception instanceof \Illuminate\Validation\ValidationException ||
               $exception instanceof \Illuminate\Database\QueryException ||
               $exception instanceof \Illuminate\Auth\Access\AuthorizationException;
    }

    /**
     * Convert general exception to ParametroException.
     */
    protected function convertToParametroException(Exception $exception): ParametroException
    {
        return match (get_class($exception)) {
            \Illuminate\Validation\ValidationException::class => 
                ParametroException::validacion('Error de validación', [
                    'errors' => $exception->errors(),
                ]),
            \Illuminate\Database\QueryException::class => 
                ParametroException::sistema('Error en la base de datos', [
                    'sql' => $exception->getSql(),
                    'bindings' => $exception->getBindings(),
                ], $exception),
            \Illuminate\Auth\Access\AuthorizationException::class => 
                ParametroException::permiso('No tienes permiso para realizar esta acción'),
            default => 
                ParametroException::sistema('Error inesperado', [], $exception),
        };
    }

    /**
     * Handle generic exceptions.
     */
    protected function handleGenericException(Exception $exception, Request $request): JsonResponse|RedirectResponse
    {
        Log::error('General exception in ParametroErrorController', [
            'exception' => $exception,
            'request' => $request->all(),
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => true,
                'message' => 'Error interno del servidor',
                'code' => 'INTERNAL_ERROR',
                'timestamp' => now()->toISOString(),
            ], 500);
        }

        return redirect()
            ->back()
            ->with('error', 'Ocurrió un error inesperado. Por favor, intenta nuevamente.');
    }

    /**
     * Render error page for critical errors.
     */
    public function renderErrorPage(string $errorCode, string $message = null): Response
    {
        return Inertia::render('Errors/Parametro', [
            'error_code' => $errorCode,
            'message' => $message ?? 'Ha ocurrido un error al procesar los parámetros.',
            'timestamp' => now()->toISOString(),
            'user' => auth()->user(),
        ]);
    }
}
