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
        Schema::create('concepto', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 150);
            $table->string('naturaleza', 10); // DEVENGADO | DEDUCCION
            $table->string('tipo', 30);
            $table->text('formula')->nullable();
            $table->string('base_calculo', 50)->nullable();
            $table->boolean('afecta_ibc')->default(false);
            $table->boolean('afecta_retfuente')->default(false);
            $table->smallInteger('orden_calculo')->default(100);
            $table->boolean('activo')->default(true);
            $table->check('naturaleza IN (\'DEVENGADO\',\'DEDUCCION\')');
        });

        Schema::create('concepto_empresa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('concepto_id')->constrained('concepto');
            $table->foreignId('empresa_id')->constrained('empresa');
            $table->text('formula')->nullable();
            $table->decimal('valor_fijo', 15, 2)->nullable();
            $table->boolean('activo')->default(true);
        });

        Schema::create('tipo_novedad', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 150);
            $table->string('categoria', 30); // HE | AUSENTISMO | VACACIONES...
            $table->foreignId('concepto_id')->nullable()->constrained('concepto');
            $table->boolean('requiere_soporte')->default(false);
            $table->boolean('descuenta_dias')->default(false);
        });

        Schema::create('novedad', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrato_id')->constrained('contrato');
            $table->foreignId('periodo_id')->constrained('periodo_nomina');
            $table->foreignId('tipo_novedad_id')->constrained('tipo_novedad');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->decimal('cantidad', 10, 4)->nullable();
            $table->decimal('valor_manual', 15, 2)->nullable();
            $table->string('estado', 20)->default('PENDIENTE');
            $table->text('observacion')->nullable();
            $table->integer('created_by'); // FK a usuario definida más adelante
            $table->timestampTz('created_at')->default(now());
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('novedad');
        Schema::dropIfExists('tipo_novedad');
        Schema::dropIfExists('concepto_empresa');
        Schema::dropIfExists('concepto');
    }
};
