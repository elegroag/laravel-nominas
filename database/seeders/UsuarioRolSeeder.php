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

        // Obtener usuarios y roles
        $usuarios = Usuario::all();
        $roles = Rol::all();

        if ($usuarios->isEmpty() || $roles->isEmpty()) {
            $this->command->error('No hay usuarios o roles. Ejecuta los seeders correspondientes primero.');
            return;
        }

        // Asignaciones simples de usuario-rol
        $asignaciones = [];

        // Usuario admin - Rol ADMIN
        $admin = $usuarios->where('username', 'admin')->first();
        if ($admin) {
            $asignaciones[] = [
                'usuario_id' => $admin->id,
                'rol_id' => $roles->where('codigo', 'ADMIN')->first()->id,
                'created_at' => now(),
            ];
        }

        // Usuario jadmin - Rol ADMIN
        $jadmin = $usuarios->where('username', 'jadmin')->first();
        if ($jadmin) {
            $asignaciones[] = [
                'usuario_id' => $jadmin->id,
                'rol_id' => $roles->where('codigo', 'ADMIN')->first()->id,
                'created_at' => now(),
            ];
        }

        // Contadores - Rol CONTADOR
        $contadores = $usuarios->whereIn('username', ['contador1', 'contador2']);
        $rolContador = $roles->where('codigo', 'CONTADOR')->first();

        foreach ($contadores as $contador) {
            $asignaciones[] = [
                'usuario_id' => $contador->id,
                'rol_id' => $rolContador->id,
                'created_at' => now(),
            ];
        }

        // Empleado1 - Rol EMPLEADO
        $empleado1 = $usuarios->where('username', 'empleado1')->first();
        if ($empleado1) {
            $asignaciones[] = [
                'usuario_id' => $empleado1->id,
                'rol_id' => $roles->where('codigo', 'EMPLEADO')->first()->id,
                'created_at' => now(),
            ];
        }

        // Empleado2 - Rol EMPLEADO
        $empleado2 = $usuarios->where('username', 'empleado2')->first();
        if ($empleado2) {
            $asignaciones[] = [
                'usuario_id' => $empleado2->id,
                'rol_id' => $roles->where('codigo', 'EMPLEADO')->first()->id,
                'created_at' => now(),
            ];
        }

        // Supervisor - Rol EMPLEADO
        $supervisor = $usuarios->where('username', 'supervisor')->first();
        if ($supervisor) {
            $asignaciones[] = [
                'usuario_id' => $supervisor->id,
                'rol_id' => $roles->where('codigo', 'EMPLEADO')->first()->id,
                'created_at' => now(),
            ];
        }

        // Gerente - Rol EMPLEADO
        $gerente = $usuarios->where('username', 'gerente')->first();
        if ($gerente) {
            $asignaciones[] = [
                'usuario_id' => $gerente->id,
                'rol_id' => $roles->where('codigo', 'EMPLEADO')->first()->id,
                'created_at' => now(),
            ];
        }

        // Demo - Rol EMPLEADO
        $demo = $usuarios->where('username', 'demo')->first();
        if ($demo) {
            $asignaciones[] = [
                'usuario_id' => $demo->id,
                'rol_id' => $roles->where('codigo', 'EMPLEADO')->first()->id,
                'created_at' => now(),
            ];
        }

        // Insertar asignaciones en lotes
        $chunks = array_chunk($asignaciones, 100);
        foreach ($chunks as $chunk) {
            DB::table('usuario_rol')->insert($chunk);
        }

        // Reactivar restricciones de claves foráneas
        DB::statement('SET session_replication_role = DEFAULT');

        $totalAsignaciones = count($asignaciones);
        $this->command->info("Se crearon {$totalAsignaciones} asignaciones de usuario-rol exitosamente.");

        $this->command->info('Resumen de asignaciones:');
        $this->command->info('- admin: Rol ADMIN');
        $this->command->info('- jadmin: Rol ADMIN');
        $this->command->info('- contador1, contador2: Rol CONTADOR');
        $this->command->info('- empleado1: Rol EMPLEADO');
        $this->command->info('- empleado2: Rol EMPLEADO');
        $this->command->info('- supervisor: Rol EMPLEADO');
        $this->command->info('- gerente: Rol EMPLEADO');
        $this->command->info('- demo: Rol EMPLEADO');
    }
}
