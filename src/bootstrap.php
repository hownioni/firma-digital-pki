<?php
declare(strict_types=1);

require __DIR__ . '/autoload.php';

$configuracion = require dirname(__DIR__) . '/config.php';
date_default_timezone_set($configuracion['zona_horaria']);
ini_set('display_errors', '0');

return $configuracion;
