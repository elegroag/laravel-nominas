<?php

namespace App\Observers;

use App\Models\Concepto;
use App\Models\ConceptoEmpresa;
use App\Models\Novedad;
use App\Models\PeriodoNomina;
use App\Services\Business\ConceptoBusinessService;
use App\Services\Business\NovedadBusinessService;
use App\Services\Business\PeriodoNominaBusinessService;
use Exception;

class ConceptoObserver
{
    protected ConceptoBusinessService $service;

    public function __construct(ConceptoBusinessService $service)
    {
        $this->service = $service;
    }

    /**
     * Handle the Concepto "creating" event.
     */
    public function creating(Concepto $concepto): void
    {
        // Validar reglas de negocio antes de crear
        $errores = $this->service->validarReglasConcepto($concepto->toArray());
        
        if (!empty($errores)) {
            throw new Exception('Error de validación: ' . implode(', ', $errores));
        }
    }

    /**
     * Handle the Concepto "updating" event.
     */
    public function updating(Concepto $concepto): void
    {
        // Validar reglas de negocio antes de actualizar
        $errores = $this->service->validarReglasConcepto($concepto->toArray());
        
        if (!empty($errores)) {
            throw new Exception('Error de validación: ' . implode(', ', $errores));
        }
    }

    /**
     * Handle the Concepto "deleting" event.
     */
    public function deleting(Concepto $concepto): void
    {
        // Validar que el concepto pueda ser eliminado
        $validacion = $this->service->puedeEliminarConcepto($concepto);
        
        if (!$validacion['puede_eliminar']) {
            throw new Exception('No se puede eliminar el concepto: ' . implode(', ', $validacion['errores']));
        }
    }
}

class ConceptoEmpresaObserver
{
    /**
     * Handle the ConceptoEmpresa "creating" event.
     */
    public function creating(ConceptoEmpresa $conceptoEmpresa): void
    {
        // Validar que no exista una configuración duplicada
        $existe = ConceptoEmpresa::where('concepto_id', $conceptoEmpresa->concepto_id)
            ->where('empresa_id', $conceptoEmpresa->empresa_id)
            ->exists();

        if ($existe) {
            throw new Exception('Ya existe una configuración para este concepto y empresa.');
        }

        // Validar que no tenga fórmula y valor fijo simultáneamente
        if ($conceptoEmpresa->formula && $conceptoEmpresa->valor_fijo) {
            throw new Exception('No puede especificar fórmula y valor fijo simultáneamente.');
        }
    }

    /**
     * Handle the ConceptoEmpresa "updating" event.
     */
    public function updating(ConceptoEmpresa $conceptoEmpresa): void
    {
        // Validar que no exista una configuración duplicada (ignorando el actual)
        $existe = ConceptoEmpresa::where('concepto_id', $conceptoEmpresa->concepto_id)
            ->where('empresa_id', $conceptoEmpresa->empresa_id)
            ->where('id', '!=', $conceptoEmpresa->id)
            ->exists();

        if ($existe) {
            throw new Exception('Ya existe una configuración para este concepto y empresa.');
        }

        // Validar que no tenga fórmula y valor fijo simultáneamente
        if ($conceptoEmpresa->formula && $conceptoEmpresa->valor_fijo) {
            throw new Exception('No puede especificar fórmula y valor fijo simultáneamente.');
        }
    }
}

class NovedadObserver
{
    protected NovedadBusinessService $service;

    public function __construct(NovedadBusinessService $service)
    {
        $this->service = $service;
    }

    /**
     * Handle the Novedad "creating" event.
     */
    public function creating(Novedad $novedad): void
    {
        // Validar que no exista una novedad duplicada
        $existe = Novedad::where('contrato_id', $novedad->contrato_id)
            ->where('tipo_novedad_id', $novedad->tipo_novedad_id)
            ->where('fecha_inicio', $novedad->fecha_inicio)
            ->exists();

        if ($existe) {
            throw new Exception('Ya existe una novedad con las mismas características.');
        }

        // Validar límites por período
        $cantidad = Novedad::where('contrato_id', $novedad->contrato_id)
            ->where('periodo_nomina_id', $novedad->periodo_nomina_id)
            ->count();

        if ($cantidad >= 20) {
            throw new Exception('Se ha excedido el límite de novedades permitidas para este período.');
        }
    }

    /**
     * Handle the Novedad "updating" event.
     */
    public function updating(Novedad $novedad): void
    {
        // Solo permitir actualizar si está en estado PENDIENTE
        if ($novedad->estado !== 'PENDIENTE') {
            throw new Exception('Solo las novedades en estado PENDIENTE pueden ser modificadas.');
        }
    }

    /**
     * Handle the Novedad "saving" event.
     */
    public function saving(Novedad $novedad): void
    {
        // Calcular valor automáticamente si no está definido
        if (!$novedad->valor) {
            $novedad->valor = $this->service->calcularValorNovedad($novedad);
        }
    }
}

class PeriodoNominaObserver
{
    protected PeriodoNominaBusinessService $service;

    public function __construct(PeriodoNominaBusinessService $service)
    {
        $this->service = $service;
    }

    /**
     * Handle the PeriodoNomina "updating" event.
     */
    public function updating(PeriodoNomina $periodo): void
    {
        // Validar que se pueda cambiar de estado
        if ($periodo->isDirty('estado')) {
            $nuevoEstado = $periodo->estado;
            $estadoActual = $periodo->getOriginal('estado');

            if ($nuevoEstado === 'CERRADO') {
                $validacion = $this->service->puedeCerrarPeriodo($periodo);
                if (!$validacion['puede_cerrar']) {
                    throw new Exception('No se puede cerrar el período: ' . implode(', ', $validacion['errores']));
                }
            }

            if ($nuevoEstado === 'ABIERTO' && $estadoActual === 'CERRADO') {
                $validacion = $this->service->puedeReabrirPeriodo($periodo);
                if (!$validacion['puede_reabrir']) {
                    throw new Exception('No se puede reabrir el período: ' . implode(', ', $validacion['errores']));
                }
            }
        }
    }

    /**
     * Handle the PeriodoNomina "deleting" event.
     */
    public function deleting(PeriodoNomina $periodo): void
    {
        // Validar que no tenga novedades asociadas
        $novedades = Novedad::where('periodo_nomina_id', $periodo->id)->count();
        
        if ($novedades > 0) {
            throw new Exception('No se puede eliminar un período que tiene novedades asociadas.');
        }

        // Validar que no esté cerrado
        if ($periodo->estado === 'CERRADO') {
            throw new Exception('No se puede eliminar un período cerrado.');
        }
    }
}
