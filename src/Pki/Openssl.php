<?php
declare(strict_types=1);

namespace App\Pki;

/**
 * Utilidades comunes para la extensión openssl de PHP.
 */
final class Openssl
{
    /**
     * OpenSSL acumula sus errores en una cola interna; si no se vacía,
     * un error viejo puede aparecer como si fuera de la operación actual.
     *
     * @return list<string> los errores que había en la cola
     */
    public static function limpiarErrores(): array
    {
        $errores = [];
        while (($error = openssl_error_string()) !== false) {
            $errores[] = $error;
        }
        return $errores;
    }

    private function __construct()
    {
    }
}
