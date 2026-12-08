<?php
declare(strict_types=1);

namespace App\Datos;

use App\Modelo\Administrador;
use App\Pki\CertificadoX509;

class AdministradorRepositorio extends Repositorio
{
    /** El certificado raíz vigente (o null si nunca se ha generado). */
    public function buscarActivo(): ?Administrador
    {
        $fila = $this->ejecutar('SELECT * FROM administrador WHERE activo = 1 ORDER BY id DESC LIMIT 1')->fetch();
        return $fila ? $this->mapear($fila) : null;
    }

    /** Guarda un nuevo certificado raíz y desactiva los anteriores. */
    public function guardarNuevoActivo(Administrador $admin): void
    {
        $this->getDatabase()->transaccion(function () use ($admin): void {
            $this->ejecutar('UPDATE administrador SET activo = 0 WHERE activo = 1');
            $certificado = $admin->getCertificado();
            $this->ejecutar(
                'INSERT INTO administrador
                   (nombre, correo, unidad, organizacion, localidad, estado, pais,
                    certificado_pem, numero_serie, huella_sha256, valido_desde, valido_hasta, activo)
                 VALUES
                   (:nombre, :correo, :unidad, :organizacion, :localidad, :estado, :pais,
                    :pem, :serie, :huella, :desde, :hasta, 1)',
                $this->parametrosIdentidad($admin->getIdentidad()) + [
                    'pem'    => $certificado->getPem(),
                    'serie'  => $certificado->getNumeroSerie(),
                    'huella' => $certificado->getHuella(),
                    'desde'  => $certificado->getValidoDesde()->format('Y-m-d H:i:s'),
                    'hasta'  => $certificado->getValidoHasta()->format('Y-m-d H:i:s'),
                ]
            );
            $admin->setId($this->ultimoId());
            $admin->setActivo(true);
        });
    }

    public function contarHistorial(): int
    {
        return (int) $this->ejecutar('SELECT COUNT(*) FROM administrador')->fetchColumn();
    }

    private function mapear(array $fila): Administrador
    {
        $admin = new Administrador($this->identidadDesdeFila($fila), new CertificadoX509($fila['certificado_pem']));
        $admin->setId((int) $fila['id']);
        $admin->setActivo((bool) $fila['activo']);
        $admin->setCreadoEn($fila['creado_en']);
        return $admin;
    }
}
