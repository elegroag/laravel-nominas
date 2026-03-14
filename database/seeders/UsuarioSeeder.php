<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Usuario;
use App\Models\Empleado;
use App\Models\Rol;
use App\Models\UsuarioRol;
use App\Models\MenuItem;

class UsuarioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Desactivar restricciones de claves foráneas
        DB::statement('SET session_replication_role = replica');

        // Limpiar tabla existente
        DB::table('usuario')->truncate();

        // Obtener roles existentes
        $rolAdmin = Rol::where('codigo', 'ADMIN')->first();
        $rolContador = Rol::where('codigo', 'CONTADOR')->first();
        $rolEmpleado = Rol::where('codigo', 'EMPLEADO')->first();

        if (!$rolAdmin || !$rolContador || !$rolEmpleado) {
            $this->command->error('Roles no encontrados. Ejecuta RolSeeder primero.');
            return;
        }

        // Crear usuarios de prueba
        $usuarios = [
            [
                'username' => 'admin',
                'email' => 'admin@comfaca.com',
                'password' => Hash::make('Admin123!@#'),
                'activo' => true,
                'ultimo_acceso' => now(),
                'rol_id' => $rolAdmin->id,
                'empleado_id' => null,
            ],
            [
                'username' => 'jadmin',
                'email' => 'juan.admin@comfaca.com',
                'password' => Hash::make('Admin123!@#'),
                'activo' => true,
                'ultimo_acceso' => now()->subMinutes(30),
                'rol_id' => $rolAdmin->id,
                'empleado_id' => null,
            ],
            [
                'username' => 'contador1',
                'email' => 'maria.contador@comfaca.com',
                'password' => Hash::make('Contador123!@#'),
                'activo' => true,
                'ultimo_acceso' => now()->subHours(2),
                'rol_id' => $rolContador->id,
                'empleado_id' => null,
            ],
            [
                'username' => 'contador2',
                'email' => 'carlos.contador@comfaca.com',
                'password' => Hash::make('Contador123!@#'),
                'activo' => true,
                'ultimo_acceso' => now()->subDays(1),
                'rol_id' => $rolContador->id,
                'empleado_id' => null,
            ],
            [
                'username' => 'empleado1',
                'email' => 'ana.empleado@comfaca.com',
                'password' => Hash::make('Empleado123!@#'),
                'activo' => true,
                'ultimo_acceso' => now()->subHours(5),
                'rol_id' => $rolEmpleado->id,
                'empleado_id' => null,
            ],
            [
                'username' => 'empleado2',
                'email' => 'luis.empleado@comfaca.com',
                'password' => Hash::make('Empleado123!@#'),
                'activo' => true,
                'ultimo_acceso' => now()->subDays(2),
                'rol_id' => $rolEmpleado->id,
                'empleado_id' => null,
            ],
            [
                'username' => 'empleado3',
                'email' => 'sandra.empleado@comfaca.com',
                'password' => Hash::make('Empleado123!@#'),
                'activo' => false, // Usuario inactivo para pruebas
                'ultimo_acceso' => now()->subDays(7),
                'rol_id' => $rolEmpleado->id,
                'empleado_id' => null,
            ],
            [
                'username' => 'supervisor',
                'email' => 'pedro.supervisor@comfaca.com',
                'password' => Hash::make('Super123!@#'),
                'activo' => true,
                'ultimo_acceso' => now()->subMinutes(15),
                'rol_id' => $rolEmpleado->id,
                'empleado_id' => null,
            ],
            [
                'username' => 'gerente',
                'email' => 'laura.gerente@comfaca.com',
                'password' => Hash::make('Gerente123!@#'),
                'activo' => true,
                'ultimo_acceso' => now()->subHours(1),
                'rol_id' => $rolEmpleado->id,
                'empleado_id' => null,
            ],
            [
                'username' => 'demo',
                'email' => 'demo@comfaca.com',
                'password' => Hash::make('Demo123!@#'),
                'activo' => true,
                'ultimo_acceso' => now()->subMinutes(45),
                'rol_id' => $rolEmpleado->id,
                'empleado_id' => null,
            ],
        ];

        // Insertar usuarios
        foreach ($usuarios as $usuarioData) {
            Usuario::create($usuarioData);
        }

        // Reactivar restricciones de claves foráneas
        DB::statement('SET session_replication_role = DEFAULT');

        $this->command->info('Usuarios creados exitosamente:');
        $this->command->info('- admin / Admin123!@# (Administrador principal)');
        $this->command->info('- jadmin / Admin123!@# (Administrador secundario)');
        $this->command->info('- contador1 / Contador123!@# (Contador principal)');
        $this->command->info('- contador2 / Contador123!@# (Contador secundario)');
        $this->command->info('- empleado1 / Empleado123!@# (Empleado activo)');
        $this->command->info('- empleado2 / Empleado123!@# (Empleado activo)');
        $this->command->info('- empleado3 / Empleado123!@# (Empleado INACTIVO)');
        $this->command->info('- supervisor / Super123!@# (Supervisor)');
        $this->command->info('- gerente / Gerente123!@# (Gerente)');
        $this->command->info('- demo / Demo123!@# (Usuario demo)');
    }
}
