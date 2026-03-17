<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Auditoria;
use App\Models\Usuario;

class AuditoriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Desactivar restricciones de claves foráneas
        DB::statement('SET session_replication_role = replica');

        // Limpiar tabla existente
        DB::table('audit_log')->truncate();

        // Obtener usuarios
        $usuarios = Usuario::all();

        if ($usuarios->isEmpty()) {
            $this->command->error('No hay usuarios. Ejecuta UsuarioSeeder primero.');
            return;
        }

        // Crear registros de auditoría de prueba
        $auditorias = [];

        // Auditorías para el usuario admin
        $admin = $usuarios->where('username', 'admin')->first();
        if ($admin) {
            $auditorias[] = [
                'usuario_id' => $admin->id,
                'accion' => 'create_usuario',
                'entidad' => 'usuario',
                'entidad_id' => null,
                'payload_prev' => null,
                'payload_new' => json_encode([
                    'username' => 'jadmin',
                    'email' => 'juan.admin@comfaca.com',
                    'rol_id' => 1,
                    'activo' => true
                ]),
                'ip_origen' => '192.168.1.100',
                'created_at' => now()->subHours(2),
            ];

            $auditorias[] = [
                'usuario_id' => $admin->id,
                'accion' => 'login',
                'entidad' => 'sesion',
                'entidad_id' => null,
                'payload_prev' => null,
                'payload_new' => json_encode([
                    'login_method' => 'web',
                    'session_id' => 'sess_' . uniqid()
                ]),
                'ip_origen' => '192.168.1.100',
                'created_at' => now()->subMinutes(30),
            ];

            $auditorias[] = [
                'usuario_id' => $admin->id,
                'accion' => 'update_usuario',
                'entidad' => 'usuario',
                'entidad_id' => 2,
                'payload_prev' => json_encode([
                    'email' => 'old.email@comfaca.com',
                    'activo' => false
                ]),
                'payload_new' => json_encode([
                    'email' => 'juan.admin@comfaca.com',
                    'activo' => true
                ]),
                'ip_origen' => '192.168.1.100',
                'created_at' => now()->subHour(),
            ];
        }

        // Auditorías para el usuario contador1
        $contador1 = $usuarios->where('username', 'contador1')->first();
        if ($contador1) {
            $auditorias[] = [
                'usuario_id' => $contador1->id,
                'accion' => 'view_nomina',
                'entidad' => 'nomina',
                'entidad_id' => null,
                'payload_prev' => null,
                'payload_new' => json_encode([
                    'periodo' => '2024-01',
                    'empresa_id' => 1
                ]),
                'ip_origen' => '192.168.1.101',
                'created_at' => now()->subHours(3),
            ];

            $auditorias[] = [
                'usuario_id' => $contador1->id,
                'accion' => 'create_liquidacion',
                'entidad' => 'liquidacion',
                'entidad_id' => 123,
                'payload_prev' => null,
                'payload_new' => json_encode([
                    'empleado_id' => 45,
                    'periodo_nomina_id' => 1,
                    'salario_base' => 2500000,
                    'total_devengado' => 2800000
                ]),
                'ip_origen' => '192.168.1.101',
                'created_at' => now()->subHours(4),
            ];
        }

        // Auditorías para el usuario empleado1
        $empleado1 = $usuarios->where('username', 'empleado1')->first();
        if ($empleado1) {
            $auditorias[] = [
                'usuario_id' => $empleado1->id,
                'accion' => 'edit_profile',
                'entidad' => 'usuario',
                'entidad_id' => $empleado1->id,
                'payload_prev' => json_encode([
                    'email' => 'old.email@comfaca.com'
                ]),
                'payload_new' => json_encode([
                    'email' => 'ana.empleado@comfaca.com'
                ]),
                'ip_origen' => '192.168.1.102',
                'created_at' => now()->subHours(5),
            ];

            $auditorias[] = [
                'usuario_id' => $empleado1->id,
                'accion' => 'change_password',
                'entidad' => 'usuario',
                'entidad_id' => $empleado1->id,
                'payload_prev' => null,
                'payload_new' => json_encode([
                    'password_changed' => true,
                    'previous_password_hash' => 'old_hash_12345'
                ]),
                'ip_origen' => '192.168.1.102',
                'created_at' => now()->subDays(1),
            ];
        }

        // Auditorías fallidas
        $auditorias[] = [
            'usuario_id' => null, // Intento fallido sin autenticación
            'accion' => 'login_failed',
            'entidad' => 'autenticacion',
            'entidad_id' => null,
            'payload_prev' => null,
            'payload_new' => json_encode([
                'username_attempted' => 'unknown_user',
                'ip_address' => '192.168.1.200'
            ]),
            'ip_origen' => '192.168.1.200',
            'created_at' => now()->subMinutes(15),
        ];

        $auditorias[] = [
            'usuario_id' => $admin->id,
            'accion' => 'delete_usuario',
            'entidad' => 'usuario',
            'entidad_id' => 999,
            'payload_prev' => json_encode([
                'username' => 'test_user',
                'email' => 'test@comfaca.com',
                'activo' => true
            ]),
            'payload_new' => null,
            'ip_origen' => '192.168.1.100',
            'created_at' => now()->subMinutes(45),
        ];

        // Insertar auditorías en lotes
        $chunks = array_chunk($auditorias, 50);
        foreach ($chunks as $chunk) {
            DB::table('audit_log')->insert($chunk);
        }

        // Reactivar restricciones de claves foráneas
        DB::statement('SET session_replication_role = DEFAULT');

        $totalAuditorias = count($auditorias);
        $this->command->info("Se crearon {$totalAuditorias} registros de auditoría exitosamente.");

        $this->command->info('Resumen de auditorías:');
        $this->command->info('- Registros exitosos: ' . ($totalAuditorias - 2));
        $this->command->info('- Registros fallidos: 2');
        $this->command->info('- Usuarios auditados: ' . $usuarios->count());
        $this->command->info('- Rango de fechas: ' . now()->subDays(1)->format('Y-m-d') . ' a ' . now()->format('Y-m-d'));
    }
}
