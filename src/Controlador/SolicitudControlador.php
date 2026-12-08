<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Datos\AdministradorRepositorio;
use App\Datos\SolicitudRepositorio;
use App\Datos\UsuarioRepositorio;
use App\Http\Peticion;
use App\Http\Respuesta;
use App\Modelo\SolicitudEmpleo;
use App\Pki\CertificadoX509;
use App\Pki\FirmaElectronicaUser;
use App\Pki\PkiException;
use App\Pki\VerificadorCadena;
use DateTimeImmutable;

/**
 * Solicitudes de empleo: firma (usuario) y revisión (administrador).
 */
class SolicitudControlador extends Controlador
{
    private SolicitudRepositorio $solicitudes;
    private UsuarioRepositorio $usuarios;

    public function __construct(
        AdministradorRepositorio $administradores,
        SolicitudRepositorio $solicitudes,
        UsuarioRepositorio $usuarios
    ) {
        parent::__construct($administradores);
        $this->solicitudes = $solicitudes;
        $this->usuarios = $usuarios;
    }

    public function enviar(Peticion $peticion): Respuesta
    {
        $solicitud = new SolicitudEmpleo();
        $solicitud->setNombre($peticion->campo('nombre'));
        $solicitud->setCorreo($peticion->campo('correo'));
        $solicitud->setTelefono($peticion->campo('telefono'));
        $solicitud->setPuesto($peticion->campo('puesto'));
        $solicitud->setExperiencia($peticion->campo('experiencia'));

        $certificado = new CertificadoX509($peticion->contenidoArchivo('certificado', 'tu certificado (.crt)'));
        $firmante = new FirmaElectronicaUser();
        $firmante->setCertificado($certificado);
        $firmante->cargarLlavePrivada($peticion->contenidoArchivo('llave', 'tu llave privada (.pem)'));
        if (!$firmante->llaveCorrespondeACertificado()) {
            throw new PkiException('La llave privada no corresponde al certificado que subiste. Usa los dos archivos del mismo par (si regeneraste tus llaves, usa la llave nueva con el certificado nuevo).');
        }

        $solicitud->setFechaFirma((new DateTimeImmutable())->format('Y-m-d H:i:s'));
        $solicitud->setFirmaHex($firmante->firmarDocumento($solicitud->cadenaOriginal()));
        $solicitud->setCertificado($certificado);
        $solicitud->setUsuarioId($this->usuarios->buscarPorCorreo($certificado->getSujeto()->getCorreo())?->getId());
        $this->solicitudes->insertar($solicitud);

        return Respuesta::exito('Solicitud firmada y enviada. El administrador ya puede revisarla.', [
            'solicitud' => $solicitud->toArray(),
        ]);
    }

    /** Listado con las dos verificaciones independientes por solicitud. */
    public function listar(): Respuesta
    {
        $admin = $this->getAdministradores()->buscarActivo();
        $verificador = new VerificadorCadena($admin?->getCertificado());

        $resultado = [];
        foreach ($this->solicitudes->listar() as $solicitud) {
            $firmante = new FirmaElectronicaUser();
            $firmante->setCertificado($solicitud->getCertificado());
            $resultado[] = $solicitud->toArray() + [
                'verificacion_firma'  => $firmante->verificarFirma($solicitud->cadenaOriginal(), $solicitud->getFirmaHex()),
                'verificacion_cadena' => $verificador->verificar($solicitud->getCertificado()),
            ];
        }
        return Respuesta::json(['ok' => true, 'hay_admin' => $admin !== null, 'solicitudes' => $resultado]);
    }
}
