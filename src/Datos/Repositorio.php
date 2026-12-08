<?php
declare(strict_types=1);

namespace App\Datos;

use App\Pki\Identidad;
use PDOStatement;

/**
 * Base de los repositorios: conexión compartida y el mapeo de las
 * columnas de identidad, que se repiten en administrador y usuario.
 */
abstract class Repositorio
{
    private Database $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    protected function getDatabase(): Database
    {
        return $this->database;
    }

    protected function ejecutar(string $sql, array $parametros = []): PDOStatement
    {
        $sentencia = $this->database->getConexion()->prepare($sql);
        $sentencia->execute($parametros);
        return $sentencia;
    }

    protected function ultimoId(): int
    {
        return (int) $this->database->getConexion()->lastInsertId();
    }

    protected function identidadDesdeFila(array $fila): Identidad
    {
        return (new Identidad())
            ->setNombre($fila['nombre'])
            ->setCorreo($fila['correo'])
            ->setUnidad($fila['unidad'])
            ->setOrganizacion($fila['organizacion'])
            ->setLocalidad($fila['localidad'])
            ->setEstado($fila['estado'])
            ->setPais($fila['pais']);
    }

    protected function parametrosIdentidad(Identidad $identidad): array
    {
        return [
            'nombre'       => $identidad->getNombre(),
            'correo'       => $identidad->getCorreo(),
            'unidad'       => $identidad->getUnidad(),
            'organizacion' => $identidad->getOrganizacion(),
            'localidad'    => $identidad->getLocalidad(),
            'estado'       => $identidad->getEstado(),
            'pais'         => $identidad->getPais(),
        ];
    }
}
