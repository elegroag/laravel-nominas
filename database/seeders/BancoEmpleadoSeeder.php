<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BancoEmpleadoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('banco_empleado')->insert([
            [
                'empleado_id' => 1,
                'banco_codigo' => '007',
                'tipo_cuenta' => 'AHORROS',
                'num_cuenta' => '9876543210',
                'principal' => true,
            ],
        ]);
    }
}
