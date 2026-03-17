<?php

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

require __DIR__.'/web/dashboard.php';
require __DIR__.'/web/auth.php';
require __DIR__.'/web/usuarios.php';
require __DIR__.'/web/usuario-roles.php';
require __DIR__.'/web/profile.php';
require __DIR__.'/web/liquidacion/liquidaciones.php';


require __DIR__.'/web/parametrizacion/menu-items.php';
require __DIR__.'/web/parametrizacion/modulos.php';
require __DIR__.'/web/parametrizacion/role-menu-items.php';
require __DIR__.'/web/parametrizacion/roles.php';

require __DIR__.'/web/pagos/deducciones-pagos.php';
require __DIR__.'/web/pagos/tipos-deduccion.php';
require __DIR__.'/web/pagos/deducciones-empleado.php';
require __DIR__.'/web/pagos/liquidaciones-definitivas.php';
require __DIR__.'/web/pagos/ordenes-pago.php';
require __DIR__.'/web/pagos/pagos-empleado.php';
require __DIR__.'/web/pagos/operadores-ss.php';
require __DIR__.'/web/pagos/afiliaciones-ss.php';
require __DIR__.'/web/pagos/liquidaciones-ss.php';

require __DIR__.'/web/main/empleados.php';
require __DIR__.'/web/main/contratos.php';
require __DIR__.'/web/main/bancos-empleado.php';
require __DIR__.'/web/main/reportes.php';
require __DIR__.'/web/main/configuracion.php';
require __DIR__.'/web/main/busqueda.php';
require __DIR__.'/web/main/acciones-masivas.php';
require __DIR__.'/web/main/main-dashboard.php';

require __DIR__.'/web/conceptos/conceptos-dashboard.php';
require __DIR__.'/web/conceptos/conceptos.php';
require __DIR__.'/web/conceptos/conceptos-empresa.php';
require __DIR__.'/web/conceptos/conceptos-novedades.php';
require __DIR__.'/web/conceptos/tipos-novedad.php';
require __DIR__.'/web/conceptos/novedades.php';
