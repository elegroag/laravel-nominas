<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Empleado;

class EmpleadoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Desactivar restricciones de claves foráneas
        DB::statement('SET session_replication_role = replica');

        // Limpiar tabla existente
        DB::table('empleado')->truncate();

        // Crear empleados de prueba para asociar con usuarios
        $empleados = [
            [
                'tipo_doc' => 'CC',
                'num_doc' => '801234567',
                'primer_nombre' => 'Juan',
                'segundo_nombre' => 'Carlos',
                'primer_apellido' => 'Pérez',
                'segundo_apellido' => 'García',
                'fecha_nacimiento' => '1985-03-15',
                'genero' => 'M',
                'email' => 'juan.perez@comfaca.com',
                'telefono' => '3001234567',
                'direccion' => 'Calle 123 #45-67',
                'ciudad' => 'Bogotá',
                'salario' => 2500000,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tipo_doc' => 'CC',
                'num_doc' => '802345678',
                'primer_nombre' => 'María',
                'segundo_nombre' => 'Fernanda',
                'primer_apellido' => 'López',
                'segundo_apellido' => 'Martínez',
                'fecha_nacimiento' => '1988-07-22',
                'genero' => 'F',
                'email' => 'maria.lopez@comfaca.com',
                'telefono' => '3002345678',
                'direccion' => 'Carrera 45 #67-89',
                'ciudad' => 'Bogotá',
                'salario' => 2800000,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tipo_doc' => 'CC',
                'num_doc' => '803456789',
                'primer_nombre' => 'Carlos',
                'segundo_nombre' => 'Alberto',
                'primer_apellido' => 'Rodríguez',
                'segundo_apellido' => 'Sánchez',
                'fecha_nacimiento' => '1990-11-10',
                'genero' => 'M',
                'email' => 'carlos.rodriguez@comfaca.com',
                'telefono' => '3003456789',
                'direccion' => 'Avenida 78 #90-12',
                'ciudad' => 'Bogotá',
                'salario' => 2200000,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tipo_doc' => 'CC',
                'num_doc' => '804567890',
                'primer_nombre' => 'Ana',
                'segundo_nombre' => 'María',
                'primer_apellido' => 'Gómez',
                'segundo_apellido' => 'Díaz',
                'fecha_nacimiento' => '1992-05-28',
                'genero' => 'F',
                'email' => 'ana.gomez@comfaca.com',
                'telefono' => '3004567890',
                'direccion' => 'Transversal 12 #34-56',
                'ciudad' => 'Bogotá',
                'salario' => 2100000,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tipo_doc' => 'CC',
                'num_doc' => '805678901',
                'primer_nombre' => 'Luis',
                'segundo_nombre' => 'José',
                'primer_apellido' => 'Hernández',
                'segundo_apellido' => 'Torres',
                'fecha_nacimiento' => '1987-09-14',
                'genero' => 'M',
                'email' => 'luis.hernandez@comfaca.com',
                'telefono' => '3005678901',
                'direccion' => 'Calle 56 #78-90',
                'ciudad' => 'Bogotá',
                'salario' => 2300000,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tipo_doc' => 'CC',
                'num_doc' => '806789012',
                'primer_nombre' => 'Sandra',
                'segundo_nombre' => 'Patricia',
                'primer_apellido' => 'Ramírez',
                'segundo_apellido' => 'Vargas',
                'fecha_nacimiento' => '1991-12-03',
                'genero' => 'F',
                'email' => 'sandra.ramirez@comfaca.com',
                'telefono' => '3006789012',
                'direccion' => 'Carrera 89 #01-23',
                'ciudad' => 'Bogotá',
                'salario' => 2400000,
                'activo' => false, // Empleado inactivo para pruebas
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tipo_doc' => 'CC',
                'num_doc' => '807890123',
                'primer_nombre' => 'Pedro',
                'segundo_nombre' => 'Miguel',
                'primer_apellido' => 'Morales',
                'segundo_apellido' => 'Castro',
                'fecha_nacimiento' => '1986-06-18',
                'genero' => 'M',
                'email' => 'pedro.morales@comfaca.com',
                'telefono' => '3007890123',
                'direccion' => 'Avenida 23 #45-67',
                'ciudad' => 'Bogotá',
                'salario' => 2600000,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tipo_doc' => 'CC',
                'num_doc' => '808901234',
                'primer_nombre' => 'Laura',
                'segundo_nombre' => 'Valentina',
                'primer_apellido' => 'Gutiérrez',
                'segundo_apellido' => 'Muñoz',
                'fecha_nacimiento' => '1989-08-25',
                'genero' => 'F',
                'email' => 'laura.gutierrez@comfaca.com',
                'telefono' => '3008901234',
                'direccion' => 'Calle 34 #56-78',
                'ciudad' => 'Bogotá',
                'salario' => 2700000,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tipo_doc' => 'CC',
                'num_doc' => '809012345',
                'primer_nombre' => 'Roberto',
                'segundo_nombre' => 'Andrés',
                'primer_apellido' => 'Silva',
                'segundo_apellido' => 'Rojas',
                'fecha_nacimiento' => '1993-04-12',
                'genero' => 'M',
                'email' => 'roberto.silva@comfaca.com',
                'telefono' => '3009012345',
                'direccion' => 'Transversal 67 #89-01',
                'ciudad' => 'Bogotá',
                'salario' => 2000000,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tipo_doc' => 'CC',
                'num_doc' => '810123456',
                'primer_nombre' => 'Carmen',
                'segundo_nombre' => 'Sofía',
                'primer_apellido' => 'Ortiz',
                'segundo_apellido' => 'Reyes',
                'fecha_nacimiento' => '1990-10-30',
                'genero' => 'F',
                'email' => 'carmen.ortiz@comfaca.com',
                'telefono' => '3000123456',
                'direccion' => 'Carrera 90 #12-34',
                'ciudad' => 'Bogotá',
                'salario' => 2150000,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        // Insertar empleados
        foreach ($empleados as $empleado) {
            Empleado::create($empleado);
        }

        // Reactivar restricciones de claves foráneas
        DB::statement('SET session_replication_role = DEFAULT');

        $this->command->info('Empleados creados exitosamente:');
        $this->command->info('- Juan Carlos Pérez García (CC 801234567)');
        $this->command->info('- María Fernanda López Martínez (CC 802345678)');
        $this->command->info('- Carlos Alberto Rodríguez Sánchez (CC 803456789)');
        $this->command->info('- Ana María Gómez Díaz (CC 804567890)');
        $this->command->info('- Luis José Hernández Torres (CC 805678901)');
        $this->command->info('- Sandra Patricia Ramírez Vargas (CC 806789012) - INACTIVO');
        $this->command->info('- Pedro Miguel Morales Castro (CC 807890123)');
        $this->command->info('- Laura Valentina Gutiérrez Muñoz (CC 808901234)');
        $this->command->info('- Roberto Andrés Silva Rojas (CC 809012345)');
        $this->command->info('- Carmen Sofía Ortiz Reyes (CC 810123456)');
    }
}
