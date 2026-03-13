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
        Schema::create('liquidacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa');
            $table->foreignId('periodo_id')->constrained('periodo_nomina');
            $table->string('tipo', 20); // ORDINARIA | COMPLEMENTARIA | RETROACTIVA
            $table->string('estado', 20)->default('PRE');
            $table->decimal('total_devengado', 18, 2)->default(0);
            $table->decimal('total_deduccion', 18, 2)->default(0);
            $table->decimal('total_neto', 18, 2)->default(0);
            $table->integer('aprobado_por')->nullable(); // FK a usuario
            $table->timestampTz('fecha_aprobacion')->nullable();
            $table->timestampTz('created_at')->default(now());
        });

        Schema::create('liquidacion_empleado', function (Blueprint $table) {
            $table->id();
            $table->foreignId('liquidacion_id')->constrained('liquidacion');
            $table->foreignId('contrato_id')->constrained('contrato');
            $table->decimal('dias_trabajados', 5, 2);
            $table->decimal('salario_base', 15, 2);
            $table->decimal('ibc', 15, 2);
            $table->decimal('total_devengado', 15, 2);
            $table->decimal('total_deduccion', 15, 2);
            $table->decimal('neto_pagar', 15, 2);
        });

        Schema::create('liquidacion_detalle', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('liquidacion_empleado_id')->constrained('liquidacion_empleado');
            $table->foreignId('concepto_id')->constrained('concepto');
            $table->decimal('cantidad', 10, 4)->nullable();
            $table->decimal('valor_unitario', 15, 6)->nullable();
            $table->decimal('valor_total', 15, 2);
            $table->text('formula_aplicada')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('liquidacion_detalle');
        Schema::dropIfExists('liquidacion_empleado');
        Schema::dropIfExists('liquidacion');
    }
};
