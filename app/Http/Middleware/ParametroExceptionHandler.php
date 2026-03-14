<?php

namespace App\Http\Middleware;

use App\Exceptions\ParametroException;
use App\Http\Controllers\ParametroErrorController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Exception;

class ParametroExceptionHandler
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response|RedirectResponse|JsonResponse
    {
        try {
            return $next($request);
        } catch (ParametroException $exception) {
            $errorController = app(ParametroErrorController::class);
            return $errorController->handle($exception, $request);
        } catch (Exception $exception) {
            $errorController = app(ParametroErrorController::class);
            return $errorController->handleGeneralException($exception, $request);
        }
    }
}
