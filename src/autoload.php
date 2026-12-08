<?php
declare(strict_types=1);

/**
 * Autocargador PSR-4 mínimo: App\Pki\Identidad -> src/Pki/Identidad.php
 */
spl_autoload_register(static function (string $clase): void {
    $prefijo = 'App\\';
    if (strncmp($clase, $prefijo, strlen($prefijo)) !== 0) {
        return;
    }
    $relativa = substr($clase, strlen($prefijo));
    $archivo = __DIR__ . '/' . str_replace('\\', '/', $relativa) . '.php';
    if (is_file($archivo)) {
        require $archivo;
    }
});
