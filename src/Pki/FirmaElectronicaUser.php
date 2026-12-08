<?php
declare(strict_types=1);

namespace App\Pki;

/**
 * Un usuario de la organización. No puede respaldarse a sí mismo: su CSR
 * queda pendiente hasta que el administrador lo firma.
 */
class FirmaElectronicaUser extends FirmaElectronica
{
    /**
     * El usuario no autofirma. Este paso solo asegura que el CSR exista:
     * el certificado lo emite FirmaElectronicaAdmin::firmarCsrUsuario().
     */
    public function emitirCertificado(): void
    {
        $this->getCsrPem();
    }

    /**
     * Recibe el certificado que firmó el admin y comprueba que de verdad
     * contenga la llave pública de este usuario.
     */
    public function recibirCertificado(CertificadoX509 $certificado): void
    {
        if ($certificado->getLlavePublicaPem() !== $this->getLlavePublicaPem()) {
            throw new PkiException('El certificado recibido no corresponde a la llave de este usuario.');
        }
        $this->setCertificado($certificado);
    }
}
