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
        Schema::create('empleado', function (Blueprint $table) {
            $table->id();
            $table->string('tipo_doc', 5);
            $table->string('num_doc', 30);
            $table->string('primer_nombre', 80);
            $table->string('segundo_nombre', 80)->nullable();
            $table->string('primer_apellido', 80);
            $table->string('segundo_apellido', 80)->nullable();
            $table->date('fecha_nacimiento');
            $table->char('genero', 1); // M | F | N
            $table->string('email', 150)->unique()->nullable();
            $table->string('telefono', 30)->nullable();
        });

        Schema::create('contrato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleado');
            $table->foreignId('empresa_id')->constrained('empresa');
            $table->foreignId('cargo_id')->constrained('cargo');
            $table->foreignId('centro_costo_id')->constrained('centro_costo');
            $table->foreignId('tipo_contrato_id')->constrained('tipo_contrato');
            $table->date('fecha_ingreso');
            $table->date('fecha_fin')->nullable();
            $table->decimal('salario_base', 15, 2);
            $table->string('tipo_salario', 20)->default('ORDINARIO'); // ORDINARIO | INTEGRAL
            $table->string('estado', 20)->default('ACTIVO'); // ACTIVO | SUSPENDIDO | RETIRADO
            $table->check('salario_base > 0');
            $table->check('fecha_fin IS NULL OR fecha_fin > fecha_ingreso');
        });

        Schema::create('banco_empleado', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleado');
            $table->string('banco_codigo', 10);
            $table->string('tipo_cuenta', 20); // AHORROS | CORRIENTE
            $table->string('num_cuenta', 30); // Almacenamiento encriptado sugerido
            $table->boolean('principal')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banco_empleado');
        Schema::dropIfExists('contrato');
        Schema::dropIfExists('empleado');
    }
};
