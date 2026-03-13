<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UsuarioRolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('usuario_rol')->insert([
            [
                'usuario_id' => 1, // jperez_admin
                'rol_id' => 1, // ADMIN
                'empresa_id' => 1, // TechSolutions Colombia
                'created_at' => now(),
            ],
        ]);
    }
}
