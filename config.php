<?php
declare(strict_types=1);

/**
 * Configuración de la conexión. Se toma de variables de entorno para no
 * escribir contraseñas en el repositorio:
 *   DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS
 */
return [
    'db' => [
        'host'       => getenv('DB_HOST') ?: 'localhost',
        'port'       => (int) (getenv('DB_PORT') ?: 3306),
        'nombre'     => getenv('DB_NAME') ?: 'firma_digital',
        'usuario'    => getenv('DB_USER') ?: 'firma',
        'contrasena' => getenv('DB_PASS') ?: 'firma',
    ],
    'zona_horaria' => 'America/Mexico_City',
];
