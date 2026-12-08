<?php
declare(strict_types=1);

namespace App\Datos;

use PDO;
use PDOException;

/**
 * Conexión PDO a MariaDB. Se crea una sola vez por petición y la
 * comparten todos los repositorios.
 */
class Database
{
    private array $configuracion;
    private ?PDO $conexion = null;

    public function __construct(array $configuracion)
    {
        $this->configuracion = $configuracion;
    }

    public function getConexion(): PDO
    {
        if ($this->conexion === null) {
            $c = $this->configuracion;
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['nombre']);
            try {
                $this->conexion = new PDO($dsn, $c['usuario'], $c['contrasena'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                throw new BaseDatosException('No hay conexión con la base de datos. Revisa que MariaDB esté encendido y los datos de config.php.', 0, $e);
            }
        }
        return $this->conexion;
    }

    /** Ejecuta $operacion dentro de una transacción (todo o nada). */
    public function transaccion(callable $operacion): mixed
    {
        $pdo = $this->getConexion();
        $pdo->beginTransaction();
        try {
            $resultado = $operacion();
            $pdo->commit();
            return $resultado;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
