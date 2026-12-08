<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Datos\AdministradorRepositorio;
use App\Datos\CertificadoRepositorio;
use App\Datos\Database;
use App\Datos\UsuarioRepositorio;
use App\Http\ArchivoDescarga;
use App\Http\Peticion;
use App\Http\Respuesta;
use App\Modelo\CertificadoUsuario;
use App\Modelo\Usuario;
use App\Pki\FirmaElectronicaUser;
use App\Pki\PkiException;

/**
 * Panel del usuario: generar llaves + CSR y recoger el certificado firmado.
 */
class UsuarioControlador extends Controlador
{
    private Database $database;
    private UsuarioRepositorio $usuarios;
    private CertificadoRepositorio $certificados;

    public function __construct(
        Database $database,
        AdministradorRepositorio $administradores,
        UsuarioRepositorio $usuarios,
        CertificadoRepositorio $certificados
    ) {
        parent::__construct($administradores);
        $this->database = $database;
        $this->usuarios = $usuarios;
        $this->certificados = $certificados;
    }

    public function generar(Peticion $peticion): Respuesta
    {
        $identidad = $this->identidadDesdeFormulario($peticion);
        try {
            $this->adminRequerido();
        } catch (PkiException $e) {
            return Respuesta::error($e->getMessage(), 409, 'sin_admin');
        }

        $usuario = $this->usuarios->buscarPorCorreo($identidad->getCorreo());
        $tieneVigentes = $usuario !== null && array_filter(
            $this->certificados->listarPorCorreo($identidad->getCorreo()),
            static fn (CertificadoUsuario $c) => in_array($c->getEstado(), [CertificadoUsuario::PENDIENTE, CertificadoUsuario::EMITIDO], true)
        ) !== [];
        if ($tieneVigentes && !$peticion->confirmado()) {
            return Respuesta::error(
                'Ya tienes un par de llaves registrado con ' . $identidad->getCorreo() . '. Si generas uno nuevo, las firmas que hiciste con el anterior dejarán de verificarse con el nuevo certificado.',
                409,
                'confirmacion_requerida'
            );
        }

        $firma = new FirmaElectronicaUser($identidad);
        $firma->generar();

        // Los archivos se preparan ANTES de guardar: si algo falla aquí, no
        // queda en la BD un CSR cuyas llaves el usuario nunca recibió.
        $slug = $identidad->getSlug();
        $archivos = [
            new ArchivoDescarga($slug . '_llave_privada.pem', $firma->exportarLlavePrivada(), 'Llave privada (el sistema no la conserva: la necesitarás para firmar)'),
            new ArchivoDescarga($slug . '_llave_publica.pem', $firma->getLlavePublicaPem(), 'Llave pública'),
            new ArchivoDescarga($slug . '_solicitud.csr', $firma->getCsrPem(), 'Solicitud de certificado (CSR)'),
        ];

        $this->database->transaccion(function () use (&$usuario, $identidad, $firma): void {
            if ($usuario === null) {
                $usuario = new Usuario($identidad);
            } else {
                $usuario->setIdentidad($identidad);
                $this->certificados->reemplazarVigentes((int) $usuario->getId());
            }
            $this->usuarios->guardar($usuario);
            $this->certificados->insertar(new CertificadoUsuario($usuario, $firma->getCsrPem()));
        });

        return Respuesta::exito(
            'Llaves generadas. Tu solicitud de certificado quedó pendiente de aprobación por el administrador.',
            ['archivos' => $archivos]
        );
    }

    /** Historial de certificados de un correo, el más reciente primero. */
    public function consultar(Peticion $peticion): Respuesta
    {
        $correo = $peticion->consulta('correo');
        if (filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            throw new PkiException('Escribe el correo con el que generaste tus llaves.');
        }
        $historial = $this->certificados->listarPorCorreo($correo);
        if ($historial === []) {
            return Respuesta::error('No hay ninguna solicitud de certificado con el correo ' . $correo . '. Genera tus llaves primero.', 404, 'no_encontrado');
        }
        return Respuesta::json([
            'ok'        => true,
            'historial' => array_map(static fn (CertificadoUsuario $c) => $c->toArray(), $historial),
        ]);
    }

    public function descargarCertificado(Peticion $peticion): Respuesta
    {
        $certificado = $this->certificados->buscarPorId((int) $peticion->consulta('id'));
        if ($certificado === null || $certificado->getCertificado() === null) {
            throw new PkiException('Ese certificado no existe o todavía no ha sido emitido.');
        }
        return Respuesta::archivo(
            $certificado->getUsuario()->getIdentidad()->getSlug() . '_certificado.crt',
            $certificado->getCertificado()->getPem(),
            'application/x-x509-user-cert'
        );
    }
}
