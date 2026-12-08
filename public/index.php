<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

/** Páginas disponibles: clave => [título, vista]. */
$paginas = [
    'inicio'    => ['Inicio', 'inicio.php'],
    'admin'     => ['Panel de administrador', 'admin.php'],
    'usuario'   => ['Panel de usuario', 'usuario.php'],
    'solicitud' => ['Solicitud de empleo', 'solicitud.php'],
];

$pagina = $_GET['p'] ?? 'inicio';
if (!is_string($pagina) || !isset($paginas[$pagina])) {
    http_response_code(404);
    $pagina = 'inicio';
}
[$titulo, $vista] = $paginas[$pagina];

require dirname(__DIR__) . '/views/layout.php';
