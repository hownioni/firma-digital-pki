<?php
declare(strict_types=1);

namespace App\Pki;

/**
 * El administrador: autoridad certificadora (raíz) de la organización.
 * Su certificado es autofirmado y su llave privada firma los CSR de los
 * usuarios.
 */
class FirmaElectronicaAdmin extends FirmaElectronica
{
    /** Raíz de la cadena: firma su propio CSR con su propia llave. */
    public function emitirCertificado(): void
    {
        $certificado = openssl_csr_sign(
            $this->getCsrPem(),
            null,                       // sin CA: autofirmado
            $this->getLlavePrivada(),
            self::DIAS_VIGENCIA,
            $this->configuracion(),
            $this->nuevoNumeroSerie()
        );
        if ($certificado === false || !openssl_x509_export($certificado, $pem)) {
            throw new PkiException('No se pudo autofirmar el certificado: ' . implode('; ', Openssl::limpiarErrores()));
        }
        Openssl::limpiarErrores();
        $this->setCertificado(new CertificadoX509($pem));
    }

    /**
     * Firma el CSR de un usuario con la llave privada del administrador,
     * usando su certificado como emisor. Requiere que antes se cargaran el
     * certificado (setCertificado) y la llave privada (cargarLlavePrivada).
     */
    public function firmarCsrUsuario(string $csrPem): CertificadoX509
    {
        if (!$this->llaveCorrespondeACertificado()) {
            throw new PkiException('La llave privada que subiste no corresponde al certificado de administrador vigente. ¿Es la llave del último certificado que generaste?');
        }
        if (@openssl_csr_get_subject($csrPem) === false) {
            Openssl::limpiarErrores();
            throw new PkiException('La solicitud de certificado (CSR) guardada está dañada.');
        }
        $certificado = openssl_csr_sign(
            $csrPem,
            $this->getCertificado()->getPem(),  // emisor: el admin
            $this->getLlavePrivada(),
            self::DIAS_VIGENCIA,
            $this->configuracion(),
            $this->nuevoNumeroSerie()
        );
        if ($certificado === false || !openssl_x509_export($certificado, $pem)) {
            throw new PkiException('No se pudo firmar el certificado del usuario: ' . implode('; ', Openssl::limpiarErrores()));
        }
        Openssl::limpiarErrores();
        return new CertificadoX509($pem);
    }
}
