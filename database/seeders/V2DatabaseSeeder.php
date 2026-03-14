<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class V2DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database for V2 (Users and Roles by Module).
     */
    public function run(): void
    {
        $this->command->info('=== Iniciando Seeders para Fase V2 ===');
        $this->command->info('Módulos: Usuarios y Roles por Módulo');
        $this->command->newLine();

        // Ejecutar seeders en el orden correcto
        $this->command->info('1. Ejecutando EmpleadoSeeder...');
        $this->call(EmpleadoSeeder::class);
        $this->command->newLine();

        $this->command->info('2. Ejecutando RolSeeder...');
        $this->call(RolSeeder::class);
        $this->command->newLine();

        $this->command->info('3. Ejecutando ModuloSeeder...');
        $this->call(ModuloSeeder::class);
        $this->command->newLine();

        $this->command->info('4. Ejecutando MenuItemSeeder...');
        $this->call(MenuItemSeeder::class);
        $this->command->newLine();

        $this->command->info('5. Ejecutando UsuarioSeeder...');
        $this->call(UsuarioSeeder::class);
        $this->command->newLine();

        $this->command->info('6. Ejecutando UsuarioRolSeeder...');
        $this->call(UsuarioRolSeeder::class);
        $this->command->newLine();

        $this->command->info('7. Ejecutando AuditoriaSeeder...');
        $this->call(AuditoriaSeeder::class);
        $this->command->newLine();

        // Mostrar resumen final
        $this->showSummary();
    }

    /**
     * Show summary of seeded data.
     */
    protected function showSummary(): void
    {
        $this->command->info('=== Resumen de Datos Creados ===');
        $this->command->newLine();

        // Contar registros en cada tabla
        $tables = [
            'empleado' => 'Empleados',
            'rol' => 'Roles',
            'modulo' => 'Módulos',
            'menu_item' => 'Items de Menú',
            'usuario' => 'Usuarios',
            'usuario_rol' => 'Asignaciones de Roles',
            'auditoria' => 'Registros de Auditoría'
        ];

        foreach ($tables as $table => $description) {
            try {
                $count = DB::table($table)->count();
                $this->command->info("- {$description}: {$count} registros");
            } catch (\Exception $e) {
                $this->command->error("- {$description}: Error al contar registros - {$e->getMessage()}");
            }
        }

        $this->command->newLine();
        $this->command->info('=== Usuarios de Prueba Creados ===');
        $this->command->info('Credenciales para acceso:');
        $this->command->newLine();
        $this->command->info('🔑 ADMINISTRADORES:');
        $this->command->info('   admin / Admin123!@#');
        $this->command->info('   jadmin / Admin123!@#');
        $this->command->newLine();
        $this->command->info('🔑 CONTADORES:');
        $this->command->info('   contador1 / Contador123!@#');
        $this->command->info('   contador2 / Contador123!@#');
        $this->command->newLine();
        $this->command->info('🔑 EMPLEADOS:');
        $this->command->info('   empleado1 / Empleado123!@#');
        $this->command->info('   empleado2 / Empleado123!@#');
        $this->command->info('   empleado3 / Empleado123!@# (INACTIVO)');
        $this->command->info('   supervisor / Super123!@#');
        $this->command->info('   gerente / Gerente123!@#');
        $this->command->newLine();
        $this->command->info('🔑 DEMO:');
        $this->command->info('   demo / Demo123!@#');
        $this->command->newLine();

        $this->command->info('=== Permisos por Usuario ===');
        $this->command->info('👑 admin: Acceso completo a todos los módulos');
        $this->command->info('👑 jadmin: Acceso casi completo (sin eliminar usuarios)');
        $this->command->info('🧮 contador1, contador2: Acceso a módulos financieros');
        $this->command->info('👤 empleado1: Acceso básico de solo lectura/edición');
        $this->command->info('👤 empleado2: Acceso limitado a Nómina y Reportes');
        $this->command->info('👤 supervisor: Gestión de usuarios y reportes');
        $this->command->info('👤 gerente: Acceso amplio sin eliminación');
        $this->command->info('👤 demo: Acceso de solo lectura');
        $this->command->newLine();

        $this->command->info('=== Notas Importantes ===');
        $this->command->info('⚠️  Las contraseñas son para desarrollo únicamente');
        $this->command->info('⚠️  En producción, usar contraseñas seguras');
        $this->command->info('⚠️  El usuario empleado3 está INACTIVO para pruebas');
        $this->command->info('✅ Todos los usuarios tienen diferentes niveles de permisos');
        $this->command->info('✅ Se han creado registros de auditoría de prueba');
        $this->command->newLine();

        $this->command->info('✅ Seeders de Fase V2 completados exitosamente!');
        $this->command->info('🚀 El sistema está listo para pruebas con datos de muestra.');
    }
}
