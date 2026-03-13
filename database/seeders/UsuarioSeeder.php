<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('usuario')->insert([
            [
                'username' => 'jperez_admin',
                'email' => 'admin@techsolutions.com',
                'password' => Hash::make('password'), // En producción usar contraseña segura
                'activo' => true,
                'ultimo_acceso' => null,
                'rol_id' => 1, // ADMIN
            ],
        ]);
    }
}
