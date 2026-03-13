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
        // Roles del Sistema
        Schema::create('rol', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 50)->unique();
            $table->string('nombre', 100);
            $table->text('descripcion')->nullable();
        });

        // Usuarios
        Schema::create('usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->nullable()->constrained('empleado');
            $table->string('username', 80)->unique();
            $table->string('email', 150)->unique();
            $table->string('password_hash', 255);
            $table->boolean('activo')->default(true);
            $table->timestampTz('ultimo_acceso')->nullable();
            $table->foreignId('rol_id')->nullable()->constrained('rol');
        });

        // Asignación de Roles
        Schema::create('usuario_rol', function (Blueprint $table) {
            $table->foreignId('usuario_id')->constrained('usuario');
            $table->foreignId('rol_id')->constrained('rol');
            $table->foreignId('empresa_id')->nullable()->constrained('empresa');
            $table->timestampTz('created_at')->default(now());
            $table->primary(['usuario_id', 'rol_id', 'empresa_id']);
        });

        // Auditoría y Seguridad
        Schema::create('audit_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('usuario_id')->nullable()->constrained('usuario');
            $table->string('accion', 60);
            $table->string('entidad', 80);
            $table->bigInteger('entidad_id')->nullable();
            $table->jsonb('payload_prev')->nullable();
            $table->jsonb('payload_new')->nullable();
            $table->ipAddress('ip_origen')->nullable();
            $table->timestampTz('created_at')->default(now());
        });

        // Módulos y Menús
        Schema::create('modulo', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50)->unique();
            $table->string('icono', 50)->nullable(); // Ej: 'fas fa-calculator'
            $table->string('color', 20)->nullable(); // Ej: '#2c3e50' o 'blue-600'
            $table->smallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
        });

        Schema::create('menu_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modulo_id')->constrained('modulo')->onDelete('cascade');
            $table->foreignId('padre_id')->nullable()->constrained('menu_item');
            $table->string('etiqueta', 100);
            $table->string('descripcion', 255)->nullable();
            $table->string('controller', 100)->nullable();
            $table->string('action', 100)->nullable();
            $table->string('ruta_url', 200)->nullable();
            $table->string('icono', 50)->nullable();
            $table->boolean('es_cabecera')->default(false);
            $table->smallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
        });

        // Índice para mejorar la carga del árbol de menú
        Schema::table('menu_item', function (Blueprint $table) {
            $table->index(['padre_id', 'orden'], 'idx_menu_padre');
        });

        // Control de acceso al menú
        Schema::create('rol_menu_item', function (Blueprint $table) {
            $table->foreignId('rol_id')->constrained('rol')->onDelete('cascade');
            $table->foreignId('menu_item_id')->constrained('menu_item')->onDelete('cascade');
            $table->boolean('per_crear')->default(false);
            $table->boolean('per_editar')->default(false);
            $table->boolean('per_eliminar')->default(false);
            $table->primary(['rol_id', 'menu_item_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rol_menu_item');
        Schema::dropIfExists('menu_item');
        Schema::dropIfExists('modulo');
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('usuario_rol');
        Schema::dropIfExists('usuario');
        Schema::dropIfExists('rol');
    }
};
