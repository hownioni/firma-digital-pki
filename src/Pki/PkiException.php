<?php
declare(strict_types=1);

namespace App\Pki;

use RuntimeException;

/**
 * Error de la capa criptográfica con un mensaje pensado para mostrarse
 * directamente a la persona que usa el sistema.
 */
class PkiException extends RuntimeException
{
}
