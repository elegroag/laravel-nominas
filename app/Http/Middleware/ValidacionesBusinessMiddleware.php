<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\Business\ConceptoBusinessService;
use App\Services\Business\NovedadBusinessService;
use App\Services\Business\PeriodoNominaBusinessService;
use App\Models\Concepto;
use App\Models\Novedad;
use App\Models\PeriodoNomina;

class ValidacionesBusinessMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $modelo, string $accion)
    {
        $response = $this->validarReglasBusiness($request, $modelo, $accion);
        
        if (!$response['valido']) {
            return response()->json([
                'message' => 'Error de validación de negocio',
                'errors' => $response['errores']
            ], 422);
        }

        return $next($request);
    }

    /**
     * Validar reglas de negocio según el modelo y acción
     */
    private function validarReglasBusiness(Request $request, string $modelo, string $accion): array
    {
        switch ($modelo) {
            case 'concepto':
                return $this->validarConcepto($request, $accion);
            case 'novedad':
                return $this->validarNovedad($request, $accion);
            case 'periodo_nomina':
                return $this->validarPeriodoNomina($request, $accion);
            default:
                return ['valido' => true, 'errores' => []];
        }
    }

    /**
     * Validar reglas de negocio para conceptos
     */
    private function validarConcepto(Request $request, string $accion): array
    {
        $service = new ConceptoBusinessService();
        $errores = [];

        switch ($accion) {
            case 'eliminar':
                $concepto = Concepto::findOrFail($request->route('concepto'));
                $validacion = $service->puedeEliminarConcepto($concepto);
                
                if (!$validacion['puede_eliminar']) {
                    $errores = $validacion['errores'];
                }
                break;

            case 'crear':
            case 'actualizar':
                $errores = $service->validarReglasConcepto($request->all());
                break;
        }

        return [
            'valido' => empty($errores),
            'errores' => $errores
        ];
    }

    /**
     * Validar reglas de negocio para novedades
     */
    private function validarNovedad(Request $request, string $accion): array
    {
        $service = new NovedadBusinessService();
        $errores = [];

        switch ($accion) {
            case 'aprobar':
                $novedad = Novedad::findOrFail($request->route('novedad'));
                $validacion = $service->puedeAprobarNovedad($novedad);
                
                if (!$validacion['puede_aprobar']) {
                    $errores = $validacion['errores'];
                }
                break;

            case 'rechazar':
                $novedad = Novedad::findOrFail($request->route('novedad'));
                $validacion = $service->puedeRechazarNovedad($novedad);
                
                if (!$validacion['puede_rechazar']) {
                    $errores = $validacion['errores'];
                }
                break;

            case 'crear':
            case 'actualizar':
                // Validaciones adicionales para crear/actualizar
                $errores = $this->validarCreacionActualizacionNovedad($request);
                break;
        }

        return [
            'valido' => empty($errores),
            'errores' => $errores
        ];
    }

    /**
     * Validar reglas de negocio para períodos de nómina
     */
    private function validarPeriodoNomina(Request $request, string $accion): array
    {
        $service = new PeriodoNominaBusinessService();
        $errores = [];

        switch ($accion) {
            case 'cerrar':
                $periodo = PeriodoNomina::findOrFail($request->route('periodo_nomina'));
                $validacion = $service->puedeCerrarPeriodo($periodo);
                
                if (!$validacion['puede_cerrar']) {
                    $errores = $validacion['errores'];
                }
                break;

            case 'reabrir':
                $periodo = PeriodoNomina::findOrFail($request->route('periodo_nomina'));
                $validacion = $service->puedeReabrirPeriodo($periodo);
                
                if (!$validacion['puede_reabrir']) {
                    $errores = $validacion['errores'];
                }
                break;
        }

        return [
            'valido' => empty($errores),
            'errores' => $errores
        ];
    }

    /**
     * Validaciones específicas para creación/actualización de novedades
     */
    private function validarCreacionActualizacionNovedad(Request $request): array
    {
        $errores = [];

        // Validar que no exista una novedad duplicada
        if ($this->existeNovedadDuplicada($request)) {
            $errores[] = 'Ya existe una novedad con las mismas características.';
        }

        // Validar que el empleado esté activo
        if (!$this->empleadoActivo($request->contrato_id)) {
            $errores[] = 'El empleado no está activo o no tiene contrato vigente.';
        }

        // Validar límites de novedades por período
        if ($this->excedeLimiteNovedadesPeriodo($request)) {
            $errores[] = 'Se ha excedido el límite de novedades permitidas para este período.';
        }

        return $errores;
    }

    /**
     * Verificar si existe una novedad duplicada
     */
    private function existeNovedadDuplicada(Request $request): bool
    {
        $query = Novedad::where('contrato_id', $request->contrato_id)
            ->where('tipo_novedad_id', $request->tipo_novedad_id)
            ->where('fecha_inicio', $request->fecha_inicio);

        if ($request->route('novedad')) {
            $query->where('id', '!=', $request->route('novedad'));
        }

        return $query->exists();
    }

    /**
     * Verificar si el empleado está activo
     */
    private function empleadoActivo(int $contratoId): bool
    {
        // Simplificado - debería validar contra el modelo Contrato
        return true;
    }

    /**
     * Verificar si se excede el límite de novedades por período
     */
    private function excedeLimiteNovedadesPeriodo(Request $request): bool
    {
        $limite = 20; // Límite configurable
        
        $cantidad = Novedad::where('contrato_id', $request->contrato_id)
            ->where('periodo_nomina_id', $request->periodo_nomina_id)
            ->count();

        return $cantidad >= $limite;
    }
}
