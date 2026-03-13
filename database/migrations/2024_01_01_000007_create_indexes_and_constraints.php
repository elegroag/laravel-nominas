<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Índices recomendados para optimización
        Schema::table('empleado', function (Blueprint $table) {
            $table->unique(['tipo_doc', 'num_doc'], 'idx_empleado_doc');
        });

        Schema::table('contrato', function (Blueprint $table) {
            $table->index(['empresa_id', 'estado'], 'idx_contrato_empresa_estado');
        });

        Schema::table('liquidacion', function (Blueprint $table) {
            $table->index(['periodo_id', 'estado'], 'idx_liquidacion_periodo');
        });

        Schema::table('audit_log', function (Blueprint $table) {
            $table->index(['entidad', 'entidad_id'], 'idx_audit_entidad');
        });

        Schema::table('tabla_parametro', function (Blueprint $table) {
            $table->index(['clave', 'vigencia_ini'], 'idx_param_clave_vigencia');
        });

        // Reglas de protección para la tabla de auditoría
        DB::statement('
            CREATE RULE no_update_audit AS ON UPDATE TO audit_log DO INSTEAD NOTHING;
        ');

        DB::statement('
            CREATE RULE no_delete_audit AS ON DELETE TO audit_log DO INSTEAD NOTHING;
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Eliminar reglas de auditoría
        DB::statement('DROP RULE IF EXISTS no_update_audit ON audit_log;');
        DB::statement('DROP RULE IF EXISTS no_delete_audit ON audit_log;');

        // Eliminar índices
        Schema::table('tabla_parametro', function (Blueprint $table) {
            $table->dropIndex('idx_param_clave_vigencia');
        });

        Schema::table('audit_log', function (Blueprint $table) {
            $table->dropIndex('idx_audit_entidad');
        });

        Schema::table('liquidacion', function (Blueprint $table) {
            $table->dropIndex('idx_liquidacion_periodo');
        });

        Schema::table('contrato', function (Blueprint $table) {
            $table->dropIndex('idx_contrato_empresa_estado');
        });

        Schema::table('empleado', function (Blueprint $table) {
            $table->dropUnique('idx_empleado_doc');
        });
    }
};
