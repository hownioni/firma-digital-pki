<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Datos\AdministradorRepositorio;
use App\Datos\CertificadoRepositorio;
use App\Datos\Database;
use App\Http\ArchivoDescarga;
use App\Http\Peticion;
use App\Http\Respuesta;
use App\Modelo\Administrador;
use App\Modelo\CertificadoUsuario;
use App\Pki\FirmaElectronicaAdmin;
use App\Pki\PkiException;

/**
 * Panel del administrador: certificado raíz y aprobación de CSR.
 */
class AdminControlador extends Controlador
{
    private Database $database;
    private CertificadoRepositorio $certificados;

    public function __construct(Database $database, AdministradorRepositorio $administradores, CertificadoRepositorio $certificados)
    {
        parent::__construct($administradores);
        $this->database = $database;
        $this->certificados = $certificados;
    }

    /** Resumen para el tablero: ¿hay raíz?, ¿cuántos CSR esperan? */
    public function estado(): Respuesta
    {
        $admin = $this->getAdministradores()->buscarActivo();
        return Respuesta::json([
            'ok'          => true,
            'admin'       => $admin?->toArray(),
            'pendientes'  => $this->certificados->contarPorEstado(CertificadoUsuario::PENDIENTE),
            // Solo cuentan los que firmó la raíz vigente: los de una raíz anterior ya no verifican.
            'emitidos'    => $admin === null ? 0 : $this->certificados->contarEmitidosPor((int) $admin->getId()),
            'historial'   => $this->getAdministradores()->contarHistorial(),
        ]);
    }

    /** Genera (o regenera) llaves y certificado raíz autofirmado. */
    public function generar(Peticion $peticion): Respuesta
    {
        $identidad = $this->identidadDesdeFormulario($peticion);
        $anterior = $this->getAdministradores()->buscarActivo();
        if ($anterior !== null && !$peticion->confirmado()) {
            return Respuesta::error(
                'Ya existe un certificado de administrador. Si generas uno nuevo, TODOS los certificados de usuario emitidos hasta ahora dejarán de verificarse.',
                409,
                'confirmacion_requerida'
            );
        }

        $firma = new FirmaElectronicaAdmin($identidad);
        $firma->generar();

        // Se preparan las descargas antes de guardar (ver UsuarioControlador).
        $archivos = [
            new ArchivoDescarga('admin_llave_privada.pem', $firma->exportarLlavePrivada(), 'Llave privada (guárdala en un lugar seguro: el sistema no la conserva)'),
            new ArchivoDescarga('admin_llave_publica.pem', $firma->getLlavePublicaPem(), 'Llave pública'),
            new ArchivoDescarga('admin_certificado.crt', $firma->getCertificado()->getPem(), 'Certificado autofirmado'),
        ];

        $this->getAdministradores()->guardarNuevoActivo(new Administrador($identidad, $firma->getCertificado()));

        return Respuesta::exito(
            $anterior === null ? 'Certificado raíz creado.' : 'Certificado raíz regenerado. Los certificados de usuario anteriores ya no se verifican contra él.',
            ['archivos' => $archivos]
        );
    }

    public function descargarCertificado(): Respuesta
    {
        $admin = $this->adminRequerido();
        return Respuesta::archivo('admin_certificado.crt', $admin->getCertificado()->getPem(), 'application/x-x509-ca-cert');
    }

    public function pendientes(): Respuesta
    {
        return Respuesta::json([
            'ok'          => true,
            'solicitudes' => array_map(static fn (CertificadoUsuario $c) => $c->toArray(), $this->certificados->listarPendientes()),
        ]);
    }

    /**
     * Firma uno o varios CSR pendientes. La llave privada del admin llega
     * en la petición, se usa en memoria y se descarta al terminar.
     */
    public function aprobar(Peticion $peticion): Respuesta
    {
        $ids = $peticion->listaEnteros('ids');
        if ($ids === []) {
            throw new PkiException('Selecciona al menos una solicitud de certificado para aprobar.');
        }
        $admin = $this->adminRequerido();

        $ca = new FirmaElectronicaAdmin();
        $ca->setCertificado($admin->getCertificado());
        $ca->cargarLlavePrivada($peticion->contenidoArchivo('llave', 'tu llave privada de administrador'));

        // Todo o nada: si un CSR falla, no queda ninguno aprobado a medias.
        $emitidos = $this->database->transaccion(function () use ($ids, $ca, $admin): array {
            $emitidos = [];
            foreach ($ids as $id) {
                $pendiente = $this->certificados->buscarPorId($id);
                if ($pendiente === null) {
                    throw new PkiException('La solicitud #' . $id . ' ya no existe.');
                }
                $pendiente->emitir($ca->firmarCsrUsuario($pendiente->getCsrPem()), (int) $admin->getId());
                $this->certificados->actualizar($pendiente);
                $emitidos[] = $pendiente->getUsuario()->getIdentidad()->getNombre();
            }
            return $emitidos;
        });

        return Respuesta::exito(
            count($emitidos) === 1
                ? 'Certificado firmado para ' . $emitidos[0] . '.'
                : count($emitidos) . ' certificados firmados.',
            ['emitidos' => $emitidos]
        );
    }

    public function rechazar(Peticion $peticion): Respuesta
    {
        $pendiente = $this->certificados->buscarPorId((int) $peticion->campo('id'));
        if ($pendiente === null) {
            throw new PkiException('La solicitud de certificado no existe.');
        }
        $pendiente->rechazar();
        $this->certificados->actualizar($pendiente);
        return Respuesta::exito('Solicitud de ' . $pendiente->getUsuario()->getIdentidad()->getNombre() . ' rechazada.');
    }
}
