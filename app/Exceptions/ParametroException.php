<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Illuminate\Http\Response;

class ParametroException extends Exception
{
    /**
     * Error codes for different types of parameter exceptions.
     */
    const ERROR_VALIDACION = 'PARAMETRO_VALIDACION';
    const ERROR_UNICIDAD = 'PARAMETRO_UNICIDAD';
    const ERROR_VIGENCIA = 'PARAMETRO_VIGENCIA';
    const ERROR_NEGOCIO = 'PARAMETRO_NEGOCIO';
    const ERROR_DEPENDENCIAS = 'PARAMETRO_DEPENDENCIAS';
    const ERROR_PERMISO = 'PARAMETRO_PERMISO';
    const ERROR_SISTEMA = 'PARAMETRO_SISTEMA';

    /**
     * The error code.
     */
    protected string $errorCode;

    /**
     * Additional context data.
     */
    protected array $context;

    /**
     * HTTP status code.
     */
    protected int $httpStatus;

    /**
     * Whether to log the error.
     */
    protected bool $shouldLog;

    /**
     * Create a new parameter exception instance.
     */
    public function __construct(
        string $message,
        string $errorCode = self::ERROR_SISTEMA,
        array $context = [],
        int $httpStatus = 500,
        bool $shouldLog = true,
        ?Exception $previous = null
    ) {
        parent::__construct($message, 0, $previous);

        $this->errorCode = $errorCode;
        $this->context = $context;
        $this->httpStatus = $httpStatus;
        $this->shouldLog = $shouldLog;

        if ($this->shouldLog) {
            $this->logError();
        }
    }

    /**
     * Create a validation error exception.
     */
    public static function validacion(string $mensaje, array $context = []): self
    {
        return new self(
            $mensaje,
            self::ERROR_VALIDACION,
            $context,
            422,
            true
        );
    }

    /**
     * Create an uniqueness error exception.
     */
    public static function unicidad(string $mensaje, array $context = []): self
    {
        return new self(
            $mensaje,
            self::ERROR_UNICIDAD,
            $context,
            409,
            true
        );
    }

    /**
     * Create a validity period error exception.
     */
    public static function vigencia(string $mensaje, array $context = []): self
    {
        return new self(
            $mensaje,
            self::ERROR_VIGENCIA,
            $context,
            422,
            true
        );
    }

    /**
     * Create a business rule error exception.
     */
    public static function negocio(string $mensaje, array $context = []): self
    {
        return new self(
            $mensaje,
            self::ERROR_NEGOCIO,
            $context,
            422,
            true
        );
    }

    /**
     * Create a dependencies error exception.
     */
    public static function dependencias(string $mensaje, array $context = []): self
    {
        return new self(
            $mensaje,
            self::ERROR_DEPENDENCIAS,
            $context,
            409,
            true
        );
    }

    /**
     * Create a permission error exception.
     */
    public static function permiso(string $mensaje, array $context = []): self
    {
        return new self(
            $mensaje,
            self::ERROR_PERMISO,
            $context,
            403,
            false
        );
    }

    /**
     * Create a system error exception.
     */
    public static function sistema(string $mensaje, array $context = [], ?Exception $previous = null): self
    {
        return new self(
            $mensaje,
            self::ERROR_SISTEMA,
            $context,
            500,
            true,
            $previous
        );
    }

    /**
     * Get the error code.
     */
    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * Get the context data.
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * Get the HTTP status code.
     */
    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    /**
     * Get the error details for API responses.
     */
    public function getErrorDetails(): array
    {
        return [
            'error' => true,
            'code' => $this->errorCode,
            'message' => $this->getMessage(),
            'context' => $this->context,
            'timestamp' => now()->toISOString(),
        ];
    }

    /**
     * Render the exception for web requests.
     */
    public function render(): Response|RedirectResponse
    {
        $request = request();

        // API requests
        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->renderJsonResponse();
        }

        // Web requests
        return $this->renderWebResponse();
    }

    /**
     * Render JSON response for API requests.
     */
    protected function renderJsonResponse(): JsonResponse
    {
        return response()->json(
            $this->getErrorDetails(),
            $this->httpStatus
        );
    }

    /**
     * Render web response with Inertia.
     */
    protected function renderWebResponse(): RedirectResponse
    {
        $message = $this->getUserFriendlyMessage();

        return redirect()
            ->back()
            ->withInput()
            ->with('error', $message);
    }

    /**
     * Get user-friendly error message.
     */
    protected function getUserFriendlyMessage(): string
    {
        return match ($this->errorCode) {
            self::ERROR_VALIDACION => 'Error de validación: ' . $this->getMessage(),
            self::ERROR_UNICIDAD => 'Conflicto de datos: ' . $this->getMessage(),
            self::ERROR_VIGENCIA => 'Error en vigencia: ' . $this->getMessage(),
            self::ERROR_NEGOCIO => 'Regla de negocio: ' . $this->getMessage(),
            self::ERROR_DEPENDENCIAS => 'Dependencias encontradas: ' . $this->getMessage(),
            self::ERROR_PERMISO => 'Permiso denegado: ' . $this->getMessage(),
            self::ERROR_SISTEMA => 'Error del sistema: Por favor, contacta al administrador.',
            default => $this->getMessage(),
        };
    }

    /**
     * Log the error with context.
     */
    protected function logError(): void
    {
        $logData = [
            'error_code' => $this->errorCode,
            'message' => $this->getMessage(),
            'context' => $this->context,
            'user_id' => auth()->id(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'url' => request()->fullUrl(),
            'method' => request()->method(),
            'timestamp' => now()->toISOString(),
        ];

        if ($this->getPrevious()) {
            $logData['previous_exception'] = [
                'class' => get_class($this->getPrevious()),
                'message' => $this->getPrevious()->getMessage(),
                'trace' => $this->getPrevious()->getTraceAsString(),
            ];
        }

        $logLevel = $this->getLogLevel();
        Log::log($logLevel, 'ParametroException: ' . $this->getMessage(), $logData);
    }

    /**
     * Get the appropriate log level.
     */
    protected function getLogLevel(): string
    {
        return match ($this->errorCode) {
            self::ERROR_VALIDACION, self::ERROR_NEGOCIO => 'warning',
            self::ERROR_UNICIDAD, self::ERROR_VIGENCIA => 'error',
            self::ERROR_DEPENDENCIAS => 'error',
            self::ERROR_PERMISO => 'warning',
            self::ERROR_SISTEMA => 'critical',
            default => 'error',
        };
    }

    /**
     * Convert exception to string for debugging.
     */
    public function __toString(): string
    {
        return "[{$this->errorCode}] {$this->getMessage()} in {$this->getFile()}:{$this->getLine()}";
    }
}
