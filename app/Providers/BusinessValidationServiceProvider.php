<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Concepto;
use App\Models\ConceptoEmpresa;
use App\Models\Novedad;
use App\Models\PeriodoNomina;
use App\Observers\ConceptoObserver;
use App\Observers\ConceptoEmpresaObserver;
use App\Observers\NovedadObserver;
use App\Observers\PeriodoNominaObserver;
use App\Services\Business\ConceptoBusinessService;
use App\Services\Business\NovedadBusinessService;
use App\Services\Business\PeriodoNominaBusinessService;

class BusinessValidationServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Registrar servicios de negocio
        $this->app->singleton(ConceptoBusinessService::class, function ($app) {
            return new ConceptoBusinessService();
        });

        $this->app->singleton(NovedadBusinessService::class, function ($app) {
            return new NovedadBusinessService();
        });

        $this->app->singleton(PeriodoNominaBusinessService::class, function ($app) {
            return new PeriodoNominaBusinessService();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Registrar observers
        Concepto::observe(ConceptoObserver::class);
        ConceptoEmpresa::observe(ConceptoEmpresaObserver::class);
        Novedad::observe(NovedadObserver::class);
        PeriodoNomina::observe(PeriodoNominaObserver::class);
    }
}
