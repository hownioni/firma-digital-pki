<?php
declare(strict_types=1);

namespace App\Pki;

use OpenSSLAsymmetricKey;

/**
 * Clase base del esquema de firma digital (como FirmaElectronica en clase).
 *
 * Reúne lo que es igual para cualquier titular: generar el par de llaves,
 * armar el CSR, firmar un documento y verificar una firma. Lo único que
 * cambia entre el administrador y un usuario es QUIÉN firma el CSR, y eso
 * lo resuelve cada clase hija en emitirCertificado().
 *
 * La llave privada solo vive en memoria dentro de una instancia: no hay
 * ningún método que la escriba a disco o a la base de datos. Se puede
 * exportar como texto PEM para entregarla al titular y nada más.
 */
abstract class FirmaElectronica
{
    public const ALGORITMO_RESUMEN = 'sha512';
    public const BITS_LLAVE = 2048;
    public const DIAS_VIGENCIA = 1825;
    public const ALGORITMO_FIRMA = OPENSSL_ALGO_SHA512;

    private ?Identidad $identidad;
    private ?OpenSSLAsymmetricKey $llavePrivada = null;
    private ?string $llavePublicaPem = null;
    private ?string $csrPem = null;
    private ?CertificadoX509 $certificado = null;

    public function __construct(?Identidad $identidad = null)
    {
        $this->identidad = $identidad;
    }

    /**
     * Pasos 1 a 4 de la guía: llave privada -> llave pública -> CSR ->
     * firma del CSR (que cada hija implementa a su manera).
     */
    public function generar(): void
    {
        $this->generarLlaves();
        $this->crearCsr();
        $this->emitirCertificado();
    }

    /** Paso 4: firmar el CSR. Cambia según el tipo de titular. */
    abstract public function emitirCertificado(): void;

    // ----------------------------------------------------------------
    //  Generación
    // ----------------------------------------------------------------

    /** Pasos 1 y 2: par RSA de 2048 bits y la llave pública derivada. */
    public function generarLlaves(): void
    {
        $llave = openssl_pkey_new($this->configuracion());
        if ($llave === false) {
            throw new PkiException('No se pudo generar el par de llaves: ' . implode('; ', Openssl::limpiarErrores()));
        }
        Openssl::limpiarErrores();
        $this->setLlavePrivada($llave);
    }

    /** Paso 3: el CSR con la identidad del titular y su llave pública. */
    public function crearCsr(): void
    {
        $identidad = $this->getIdentidad();
        $llave = $this->getLlavePrivada();
        $csr = openssl_csr_new($identidad->toDn(), $llave, $this->configuracion());
        if ($csr === false || !openssl_csr_export($csr, $pem)) {
            throw new PkiException('No se pudo crear la solicitud de certificado (CSR): ' . implode('; ', Openssl::limpiarErrores()));
        }
        Openssl::limpiarErrores();
        $this->csrPem = $pem;
    }

    /** Opciones fijas de la tabla de parámetros de la guía. */
    protected function configuracion(): array
    {
        return [
            'digest_alg'       => self::ALGORITMO_RESUMEN,
            'private_key_bits' => self::BITS_LLAVE,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
    }

    /** Número de serie aleatorio para cada certificado emitido. */
    protected function nuevoNumeroSerie(): int
    {
        return random_int(1, PHP_INT_MAX);
    }

    // ----------------------------------------------------------------
    //  Firma y verificación de documentos
    // ----------------------------------------------------------------

    /**
     * Firma la cadena original con SHA-512 y la llave privada del titular.
     * Devuelve la firma en hexadecimal.
     */
    public function firmarDocumento(string $cadenaOriginal): string
    {
        $firma = '';
        if (!openssl_sign($cadenaOriginal, $firma, $this->getLlavePrivada(), self::ALGORITMO_FIRMA)) {
            throw new PkiException('No se pudo firmar el documento: ' . implode('; ', Openssl::limpiarErrores()));
        }
        Openssl::limpiarErrores();
        return bin2hex($firma);
    }

    /**
     * Verifica una firma con la llave pública que trae el certificado de
     * esta instancia (opción 2 de la guía: llave respaldada por identidad).
     */
    public function verificarFirma(string $cadenaOriginal, string $firmaHex): ResultadoVerificacion
    {
        if (!ctype_xdigit($firmaHex) || strlen($firmaHex) % 2 !== 0) {
            return new ResultadoVerificacion(ResultadoVerificacion::ERROR, 'La firma guardada no es un valor hexadecimal válido.');
        }
        $resultado = openssl_verify(
            $cadenaOriginal,
            (string) hex2bin($firmaHex),
            $this->getCertificado()->getLlavePublica(),
            self::ALGORITMO_FIRMA
        );
        Openssl::limpiarErrores();

        return match ($resultado) {
            1 => new ResultadoVerificacion(ResultadoVerificacion::VALIDA, 'La firma corresponde al documento y a la llave del certificado adjunto.'),
            0 => new ResultadoVerificacion(ResultadoVerificacion::INVALIDA, 'La firma NO coincide: el documento fue alterado o se firmó con otra llave.'),
            default => new ResultadoVerificacion(ResultadoVerificacion::ERROR, 'OpenSSL no pudo completar la verificación.'),
        };
    }

    /** ¿La llave privada cargada es la pareja de la pública del certificado? */
    public function llaveCorrespondeACertificado(): bool
    {
        $resultado = openssl_x509_check_private_key($this->getCertificado()->getPem(), $this->getLlavePrivada());
        Openssl::limpiarErrores();
        return $resultado;
    }

    // ----------------------------------------------------------------
    //  Getters y setters
    // ----------------------------------------------------------------

    public function getIdentidad(): Identidad
    {
        if ($this->identidad === null) {
            throw new PkiException('Faltan los datos de identidad del titular.');
        }
        return $this->identidad;
    }

    public function setIdentidad(Identidad $identidad): void
    {
        $this->identidad = $identidad;
    }

    public function tieneLlavePrivada(): bool
    {
        return $this->llavePrivada !== null;
    }

    /** Solo para uso interno (firmar): la llave nunca sale como objeto. */
    protected function getLlavePrivada(): OpenSSLAsymmetricKey
    {
        if ($this->llavePrivada === null) {
            throw new PkiException('Todavía no hay una llave privada cargada.');
        }
        return $this->llavePrivada;
    }

    protected function setLlavePrivada(OpenSSLAsymmetricKey $llave): void
    {
        $this->llavePrivada = $llave;
        $this->llavePublicaPem = (string) openssl_pkey_get_details($llave)['key'];
    }

    /**
     * Carga una llave privada en PEM (la que el titular sube desde su
     * equipo). Se usa en memoria y se descarta al terminar la petición.
     */
    public function cargarLlavePrivada(string $pem): void
    {
        if (str_contains($pem, 'ENCRYPTED')) {
            throw new PkiException('La llave privada está protegida con contraseña; usa el archivo .pem que generó este sistema.');
        }
        $llave = trim($pem) === '' ? false : openssl_pkey_get_private($pem);
        Openssl::limpiarErrores();
        if ($llave === false) {
            throw new PkiException('El archivo no es una llave privada válida. Debe ser el archivo *_llave_privada.pem (comienza con "-----BEGIN PRIVATE KEY-----").');
        }
        $this->setLlavePrivada($llave);
    }

    /** Llave privada como texto PEM, solo para entregarla en la descarga. */
    public function exportarLlavePrivada(): string
    {
        if (!openssl_pkey_export($this->getLlavePrivada(), $pem)) {
            throw new PkiException('No se pudo exportar la llave privada.');
        }
        Openssl::limpiarErrores();
        return $pem;
    }

    public function getLlavePublicaPem(): string
    {
        if ($this->llavePublicaPem === null) {
            throw new PkiException('Todavía no hay una llave pública generada.');
        }
        return $this->llavePublicaPem;
    }

    public function getCsrPem(): string
    {
        if ($this->csrPem === null) {
            throw new PkiException('Todavía no se ha creado la solicitud de certificado (CSR).');
        }
        return $this->csrPem;
    }

    public function tieneCertificado(): bool
    {
        return $this->certificado !== null;
    }

    public function getCertificado(): CertificadoX509
    {
        if ($this->certificado === null) {
            throw new PkiException('Todavía no hay un certificado cargado.');
        }
        return $this->certificado;
    }

    /** Asigna el certificado y toma la identidad de su campo "sujeto". */
    public function setCertificado(CertificadoX509 $certificado): void
    {
        $this->certificado = $certificado;
        $this->identidad = $certificado->getSujeto();
    }
}
