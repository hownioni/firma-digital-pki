<?php
declare(strict_types=1);

use App\Aplicacion;
use App\Http\Peticion;

$configuracion = require dirname(__DIR__) . '/src/bootstrap.php';

(new Aplicacion($configuracion))->atender(Peticion::desdeGlobales())->enviar();
