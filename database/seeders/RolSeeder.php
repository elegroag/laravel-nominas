<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('rol')->insert([
            [
                'codigo' => 'ADMIN',
                'nombre' => 'Administrador del Sistema',
                'descripcion' => 'Acceso total al sistema',
            ],
            [
                'codigo' => 'CONTADOR',
                'nombre' => 'Contador',
                'descripcion' => 'Gestión de nómina y reportes',
            ],
            [
                'codigo' => 'EMPLEADO',
                'nombre' => 'Empleado',
                'descripcion' => 'Acceso a portal de autoservicio',
            ],
        ]);
    }
}
