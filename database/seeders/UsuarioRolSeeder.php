<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use App\Models\Rol;
use App\Models\UsuarioRol;
use App\Models\MenuItem;
use App\Models\Modulo;

class UsuarioRolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Desactivar restricciones de claves foráneas
        DB::statement('SET session_replication_role = replica');

        // Limpiar tabla existente
        DB::table('usuario_rol')->truncate();

        // Obtener usuarios, roles y menu items
        $usuarios = Usuario::all();
        $roles = Rol::all();
        $menuItems = MenuItem::with('modulo')->get();

        if ($usuarios->isEmpty() || $roles->isEmpty() || $menuItems->isEmpty()) {
            $this->command->error('No hay usuarios, roles o menu items. Ejecuta los seeders correspondientes primero.');
            return;
        }

        // Asignaciones de roles por módulo para usuarios de prueba
        $asignaciones = [];

        // Usuario admin - Acceso completo a todo
        $admin = $usuarios->where('username', 'admin')->first();
        if ($admin) {
            foreach ($menuItems as $menuItem) {
                $asignaciones[] = [
                    'usuario_id' => $admin->id,
                    'rol_id' => $roles->where('codigo', 'ADMIN')->first()->id,
                    'menu_item_id' => $menuItem->id,
                    'per_crear' => true,
                    'per_editar' => true,
                    'per_eliminar' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Usuario jadmin - Acceso casi completo
        $jadmin = $usuarios->where('username', 'jadmin')->first();
        if ($jadmin) {
            foreach ($menuItems as $menuItem) {
                // No puede eliminar usuarios
                $puedeEliminar = !str_contains($menuItem->ruta_url, 'usuarios');

                $asignaciones[] = [
                    'usuario_id' => $jadmin->id,
                    'rol_id' => $roles->where('codigo', 'ADMIN')->first()->id,
                    'menu_item_id' => $menuItem->id,
                    'per_crear' => true,
                    'per_editar' => true,
                    'per_eliminar' => $puedeEliminar,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Contadores - Acceso a módulos financieros y de nómina
        $contadores = $usuarios->whereIn('username', ['contador1', 'contador2']);
        $rolContador = $roles->where('codigo', 'CONTADOR')->first();

        foreach ($contadores as $contador) {
            foreach ($menuItems as $menuItem) {
                $moduloNombre = $menuItem->modulo->nombre;

                // Contadores tienen acceso a módulos financieros
                $accesoPermitido = in_array($moduloNombre, [
                    'Nómina', 'Contabilidad', 'Tesorería', 'Reportes', 'Parametrización'
                ]);

                if ($accesoPermitido) {
                    $asignaciones[] = [
                        'usuario_id' => $contador->id,
                        'rol_id' => $rolContador->id,
                        'menu_item_id' => $menuItem->id,
                        'per_crear' => true,
                        'per_editar' => true,
                        'per_eliminar' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }

        // Empleado1 - Acceso básico a todo
        $empleado1 = $usuarios->where('username', 'empleado1')->first();
        if ($empleado1) {
            foreach ($menuItems as $menuItem) {
                $moduloNombre = $menuItem->modulo->nombre;

                // Solo puede ver y editar, no crear ni eliminar
                $permisos = [
                    'per_crear' => false,
                    'per_editar' => true,
                    'per_eliminar' => false,
                ];

                // En módulos de usuarios, solo puede ver su propio perfil
                if (in_array($moduloNombre, ['Usuarios'])) {
                    $permisos = [
                        'per_crear' => false,
                        'per_editar' => false,
                        'per_eliminar' => false,
                    ];
                }

                $asignaciones[] = [
                    'usuario_id' => $empleado1->id,
                    'rol_id' => $roles->where('codigo', 'EMPLEADO')->first()->id,
                    'menu_item_id' => $menuItem->id,
                    'per_crear' => $permisos['per_crear'],
                    'per_editar' => $permisos['per_editar'],
                    'per_eliminar' => $permisos['per_eliminar'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Empleado2 - Acceso a módulos específicos
        $empleado2 = $usuarios->where('username', 'empleado2')->first();
        if ($empleado2) {
            foreach ($menuItems as $menuItem) {
                $moduloNombre = $menuItem->modulo->nombre;

                // Acceso limitado a módulos específicos
                $modulosPermitidos = ['Nómina', 'Reportes'];
                $accesoPermitido = in_array($moduloNombre, $modulosPermitidos);

                if ($accesoPermitido) {
                    $asignaciones[] = [
                        'usuario_id' => $empleado2->id,
                        'rol_id' => $roles->where('codigo', 'EMPLEADO')->first()->id,
                        'menu_item_id' => $menuItem->id,
                        'per_crear' => false,
                        'per_editar' => true,
                        'per_eliminar' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }

        // Supervisor - Acceso a gestión de empleados
        $supervisor = $usuarios->where('username', 'supervisor')->first();
        if ($supervisor) {
            foreach ($menuItems as $menuItem) {
                $moduloNombre = $menuItem->modulo->nombre;

                // Supervisor puede gestionar usuarios y ver reportes
                $permisos = [
                    'per_crear' => false,
                    'per_editar' => false,
                    'per_eliminar' => false,
                ];

                if ($moduloNombre === 'Usuarios') {
                    $permisos = [
                        'per_crear' => false,
                        'per_editar' => true,
                        'per_eliminar' => false,
                    ];
                } elseif ($moduloNombre === 'Reportes') {
                    $permisos = [
                        'per_crear' => false,
                        'per_editar' => true,
                        'per_eliminar' => false,
                    ];
                }

                $asignaciones[] = [
                    'usuario_id' => $supervisor->id,
                    'rol_id' => $roles->where('codigo', 'EMPLEADO')->first()->id,
                    'menu_item_id' => $menuItem->id,
                    'per_crear' => $permisos['per_crear'],
                    'per_editar' => $permisos['per_editar'],
                    'per_eliminar' => $permisos['per_eliminar'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Gerente - Acceso amplio pero sin eliminación
        $gerente = $usuarios->where('username', 'gerente')->first();
        if ($gerente) {
            foreach ($menuItems as $menuItem) {
                $moduloNombre = $menuItem->modulo->nombre;

                // Gerente puede crear y editar, pero no eliminar
                $permisos = [
                    'per_crear' => true,
                    'per_editar' => true,
                    'per_eliminar' => false,
                ];

                // En módulos críticos, solo puede editar
                if (in_array($moduloNombre, ['Parametrización'])) {
                    $permisos = [
                        'per_crear' => false,
                        'per_editar' => true,
                        'per_eliminar' => false,
                    ];
                }

                $asignaciones[] = [
                    'usuario_id' => $gerente->id,
                    'rol_id' => $roles->where('codigo', 'EMPLEADO')->first()->id,
                    'menu_item_id' => $menuItem->id,
                    'per_crear' => $permisos['per_crear'],
                    'per_editar' => $permisos['per_editar'],
                    'per_eliminar' => $permisos['per_eliminar'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Demo - Acceso de solo lectura
        $demo = $usuarios->where('username', 'demo')->first();
        if ($demo) {
            foreach ($menuItems as $menuItem) {
                $asignaciones[] = [
                    'usuario_id' => $demo->id,
                    'rol_id' => $roles->where('codigo', 'EMPLEADO')->first()->id,
                    'menu_item_id' => $menuItem->id,
                    'per_crear' => false,
                    'per_editar' => false,
                    'per_eliminar' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Insertar asignaciones en lotes
        $chunks = array_chunk($asignaciones, 100);
        foreach ($chunks as $chunk) {
            DB::table('usuario_rol')->insert($chunk);
        }

        // Reactivar restricciones de claves foráneas
        DB::statement('SET session_replication_role = DEFAULT');

        $totalAsignaciones = count($asignaciones);
        $this->command->info("Se crearon {$totalAsignaciones} asignaciones de roles por módulo exitosamente.");

        $this->command->info('Resumen de asignaciones:');
        $this->command->info('- admin: Acceso completo a todos los módulos');
        $this->command->info('- jadmin: Acceso casi completo (sin eliminar usuarios)');
        $this->command->info('- contador1, contador2: Acceso a módulos financieros');
        $this->command->info('- empleado1: Acceso básico de solo lectura/edición');
        $this->command->info('- empleado2: Acceso limitado a Nómina y Reportes');
        $this->command->info('- supervisor: Gestión de usuarios y reportes');
        $this->command->info('- gerente: Acceso amplio sin eliminación');
        $this->command->info('- demo: Acceso de solo lectura');
    }
}
