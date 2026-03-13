<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Seguridad Social
        Schema::create('operador_ss', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20); // EPS | AFP | ARL...
            $table->string('codigo', 10)->unique();
            $table->string('nombre', 200);
            $table->boolean('activo')->default(true);
        });

        Schema::create('afiliacion_ss', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrato_id')->constrained('contrato');
            $table->foreignId('operador_ss_id')->constrained('operador_ss');
            $table->string('num_afiliacion', 50)->nullable();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
        });

        // Liquidación Seguridad Social
        Schema::create('liquidacion_ss', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa');
            $table->foreignId('periodo_id')->constrained('periodo_nomina');
            $table->string('estado', 20)->default('BORRADOR');
            $table->decimal('total_salud', 15, 2)->default(0);
            $table->decimal('total_pension', 15, 2)->default(0);
            $table->decimal('total_arl', 15, 2)->default(0);
            $table->decimal('total_parafiscal', 15, 2)->default(0);
            $table->text('archivo_pila')->nullable();
        });

        Schema::create('liquidacion_ss_detalle', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('liquidacion_ss_id')->constrained('liquidacion_ss');
            $table->foreignId('contrato_id')->constrained('contrato');
            $table->decimal('ibc', 15, 2);
            $table->decimal('aporte_salud_emp', 12, 2); // Salud aporte empleado (4%)
            $table->decimal('aporte_salud_emp_', 12, 2); // Salud aporte empleador (8.5%)
            $table->decimal('aporte_pension_emp', 12, 2); // Pensión empleado (4%)
            $table->decimal('aporte_pension_emp_', 12, 2); // Pensión empleador (12%)
            $table->decimal('aporte_arl', 12, 2); // ARL (varía por riesgo)
            $table->smallInteger('dias_cotizados');
        });

        // Liquidación Definitiva
        Schema::create('liquidacion_definitiva', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrato_id')->unique()->constrained('contrato');
            $table->string('causa_retiro', 50);
            $table->date('fecha_retiro');
            $table->string('estado', 20)->default('CALCULADA');
            $table->decimal('total_cesantias', 15, 2);
            $table->decimal('total_intereses', 15, 2);
            $table->decimal('total_prima', 15, 2);
            $table->decimal('total_vacaciones', 15, 2);
            $table->decimal('total_indemnizacion', 15, 2)->default(0);
            $table->decimal('total_neto', 15, 2);
        });

        // Deducciones
        Schema::create('tipo_deduccion', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 150);
            $table->boolean('es_ley')->default(false);
            $table->decimal('tope_pct', 5, 2)->nullable();
        });

        Schema::create('deduccion_empleado', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrato_id')->constrained('contrato');
            $table->foreignId('tipo_deduccion_id')->constrained('tipo_deduccion');
            $table->decimal('valor_cuota', 15, 2);
            $table->smallInteger('num_cuotas')->nullable();
            $table->smallInteger('cuotas_pagadas')->default(0);
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->boolean('activa')->default(true);
            $table->text('descripcion')->nullable();
        });

        // Pagos
        Schema::create('orden_pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('liquidacion_id')->constrained('liquidacion');
            $table->string('estado', 20)->default('GENERADA');
            $table->date('fecha_pago');
            $table->decimal('total', 18, 2);
            $table->text('archivo_ach')->nullable();
            $table->timestampTz('created_at')->default(now());
        });

        Schema::create('pago_empleado', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('orden_pago_id')->constrained('orden_pago');
            $table->foreignId('liquidacion_empleado_id')->constrained('liquidacion_empleado');
            $table->foreignId('banco_empleado_id')->constrained('banco_empleado');
            $table->decimal('valor', 15, 2);
            $table->string('estado', 20)->default('PENDIENTE');
            $table->string('ref_transaccion', 100)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pago_empleado');
        Schema::dropIfExists('orden_pago');
        Schema::dropIfExists('deduccion_empleado');
        Schema::dropIfExists('tipo_deduccion');
        Schema::dropIfExists('liquidacion_definitiva');
        Schema::dropIfExists('liquidacion_ss_detalle');
        Schema::dropIfExists('liquidacion_ss');
        Schema::dropIfExists('afiliacion_ss');
        Schema::dropIfExists('operador_ss');
    }
};
