<?php
declare(strict_types=1);

namespace App\Datos;

use App\Modelo\SolicitudEmpleo;
use App\Pki\CertificadoX509;

class SolicitudRepositorio extends Repositorio
{
    public function insertar(SolicitudEmpleo $solicitud): void
    {
        $this->ejecutar(
            'INSERT INTO solicitud_empleo
               (usuario_id, nombre, correo, telefono, puesto, experiencia,
                fecha_firma, cadena_original, firma_hex, certificado_pem)
             VALUES
               (:usuario, :nombre, :correo, :telefono, :puesto, :experiencia,
                :fecha, :cadena, :firma, :pem)',
            [
                'usuario'     => $solicitud->getUsuarioId(),
                'nombre'      => $solicitud->getNombre(),
                'correo'      => $solicitud->getCorreo(),
                'telefono'    => $solicitud->getTelefono(),
                'puesto'      => $solicitud->getPuesto(),
                'experiencia' => $solicitud->getExperiencia(),
                'fecha'       => $solicitud->getFechaFirma(),
                'cadena'      => $solicitud->cadenaOriginal(),
                'firma'       => $solicitud->getFirmaHex(),
                'pem'         => $solicitud->getCertificado()->getPem(),
            ]
        );
        $solicitud->setId($this->ultimoId());
    }

    /** @return list<SolicitudEmpleo> la más reciente primero */
    public function listar(): array
    {
        $filas = $this->ejecutar('SELECT * FROM solicitud_empleo ORDER BY id DESC')->fetchAll();
        return array_map(fn (array $f) => $this->mapear($f), $filas);
    }

    private function mapear(array $fila): SolicitudEmpleo
    {
        $solicitud = new SolicitudEmpleo();
        $solicitud->hidratar($fila);
        $solicitud->setCertificado(new CertificadoX509($fila['certificado_pem']));
        return $solicitud;
    }
}
