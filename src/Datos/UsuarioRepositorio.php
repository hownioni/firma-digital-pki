<?php
declare(strict_types=1);

namespace App\Datos;

use App\Modelo\Usuario;

class UsuarioRepositorio extends Repositorio
{
    public function buscarPorCorreo(string $correo): ?Usuario
    {
        $fila = $this->ejecutar('SELECT * FROM usuario WHERE correo = ?', [strtolower(trim($correo))])->fetch();
        return $fila ? $this->mapear($fila) : null;
    }

    public function buscarPorId(int $id): ?Usuario
    {
        $fila = $this->ejecutar('SELECT * FROM usuario WHERE id = ?', [$id])->fetch();
        return $fila ? $this->mapear($fila) : null;
    }

    /** Inserta el usuario o actualiza sus datos si el correo ya existe. */
    public function guardar(Usuario $usuario): void
    {
        $parametros = $this->parametrosIdentidad($usuario->getIdentidad());
        if ($usuario->getId() === null) {
            $this->ejecutar(
                'INSERT INTO usuario (nombre, correo, unidad, organizacion, localidad, estado, pais)
                 VALUES (:nombre, :correo, :unidad, :organizacion, :localidad, :estado, :pais)',
                $parametros
            );
            $usuario->setId($this->ultimoId());
            return;
        }
        $this->ejecutar(
            'UPDATE usuario SET nombre = :nombre, correo = :correo, unidad = :unidad,
                    organizacion = :organizacion, localidad = :localidad, estado = :estado, pais = :pais
             WHERE id = :id',
            $parametros + ['id' => $usuario->getId()]
        );
    }

    private function mapear(array $fila): Usuario
    {
        $usuario = new Usuario($this->identidadDesdeFila($fila));
        $usuario->setId((int) $fila['id']);
        return $usuario;
    }
}
