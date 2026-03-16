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
        Schema::create('empresa', function (Blueprint $table) {
            $table->id();
            $table->string('nit', 20)->unique();
            $table->string('razon_social', 200);
            $table->char('codigo_pais', 2);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('centro_costo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa')->onDelete('cascade');
            $table->string('codigo', 30);
            $table->string('nombre', 150);
            $table->foreignId('padre_id')->nullable()->constrained('centro_costo');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('cargo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa');
            $table->string('codigo', 30);
            $table->string('nombre', 150);
            $table->smallInteger('nivel')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('tipo_contrato', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 100);
            $table->boolean('aplica_prestaciones')->default(true);
            $table->boolean('aplica_seguridad')->default(true);
            $table->timestamps();
        });

        Schema::create('periodo_nomina', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresa');
            $table->string('tipo', 20); // MENSUAL | QUINCENAL | SEMANAL
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->string('estado', 20)->default('ABIERTO'); // ABIERTO | LIQUIDADO | CERRADO
            $table->timestamps();
        });

        Schema::create('tabla_parametro', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60); // SMMLV, UVT...
            $table->decimal('valor', 18, 6);
            $table->date('vigencia_ini');
            $table->date('vigencia_fin')->nullable();
            $table->text('descripcion')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tabla_parametro');
        Schema::dropIfExists('periodo_nomina');
        Schema::dropIfExists('tipo_contrato');
        Schema::dropIfExists('cargo');
        Schema::dropIfExists('centro_costo');
        Schema::dropIfExists('empresa');
    }
};
