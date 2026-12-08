<?php
declare(strict_types=1);

namespace App\Pki;

use DateTimeImmutable;
use DateTimeZone;
use OpenSSLAsymmetricKey;

/**
 * Envoltura de un certificado X.509 en formato PEM. Expone sus datos
 * (sujeto, emisor, vigencia, huella...) y las comprobaciones que se
 * pueden hacer con él. Un certificado es información pública: esta clase
 * nunca maneja llaves privadas.
 */
class CertificadoX509
{
    private string $pem;
    private array $datos;

    public function __construct(string $pem)
    {
        $this->setPem($pem);
    }

    public function getPem(): string { return $this->pem; }

    public function setPem(string $pem): self
    {
        $pem = trim($pem);
        $datos = $pem === '' ? false : @openssl_x509_parse($pem);
        Openssl::limpiarErrores();
        if ($datos === false) {
            throw new PkiException('El archivo no es un certificado válido. Debe ser el archivo .crt que descargaste del sistema (comienza con "-----BEGIN CERTIFICATE-----").');
        }
        $this->pem = $pem . "\n";
        $this->datos = $datos;
        return $this;
    }

    public function getSujeto(): Identidad
    {
        return (new Identidad())->cargarDesdeDn($this->datos['subject'] ?? []);
    }

    public function getEmisor(): Identidad
    {
        return (new Identidad())->cargarDesdeDn($this->datos['issuer'] ?? []);
    }

    public function getNumeroSerie(): string
    {
        return (string) ($this->datos['serialNumberHex'] ?? $this->datos['serialNumber'] ?? '');
    }

    public function getAlgoritmoFirma(): string
    {
        return (string) ($this->datos['signatureTypeSN'] ?? '');
    }

    public function getValidoDesde(): DateTimeImmutable
    {
        return $this->fecha((int) $this->datos['validFrom_time_t']);
    }

    public function getValidoHasta(): DateTimeImmutable
    {
        return $this->fecha((int) $this->datos['validTo_time_t']);
    }

    /** Huella SHA-256 en hexadecimal: identifica de forma única al certificado. */
    public function getHuella(): string
    {
        return (string) openssl_x509_fingerprint($this->pem, 'sha256');
    }

    public function getLlavePublica(): OpenSSLAsymmetricKey
    {
        $llave = openssl_pkey_get_public($this->pem);
        if ($llave === false) {
            Openssl::limpiarErrores();
            throw new PkiException('No se pudo extraer la llave pública del certificado.');
        }
        return $llave;
    }

    public function getLlavePublicaPem(): string
    {
        return (string) openssl_pkey_get_details($this->getLlavePublica())['key'];
    }

    public function estaVigente(?DateTimeImmutable $momento = null): bool
    {
        $momento ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
        return $momento >= $this->getValidoDesde() && $momento <= $this->getValidoHasta();
    }

    /**
     * ¿La firma de este certificado se verifica con la llave pública de
     * $emisor? Es la prueba criptográfica de que $emisor lo firmó.
     */
    public function fueFirmadoPor(CertificadoX509 $emisor): bool
    {
        $resultado = openssl_x509_verify($this->pem, $emisor->getLlavePublica());
        Openssl::limpiarErrores();
        return $resultado === 1;
    }

    /** Autofirmado: se verifica con su propia llave pública. */
    public function esAutofirmado(): bool
    {
        return $this->fueFirmadoPor($this);
    }

    public function esIgualA(CertificadoX509 $otro): bool
    {
        return hash_equals($this->getHuella(), $otro->getHuella());
    }

    public function describir(): array
    {
        $sujeto = $this->getSujeto();
        $emisor = $this->getEmisor();
        return [
            'sujeto'       => $sujeto->getNombre() . ' <' . $sujeto->getCorreo() . '>',
            'emisor'       => $emisor->getNombre() . ' <' . $emisor->getCorreo() . '>',
            'serie'        => $this->getNumeroSerie(),
            'algoritmo'    => $this->getAlgoritmoFirma(),
            'valido_desde' => $this->getValidoDesde()->format('Y-m-d H:i'),
            'valido_hasta' => $this->getValidoHasta()->format('Y-m-d H:i'),
            'huella'       => $this->getHuella(),
        ];
    }

    private function fecha(int $marca): DateTimeImmutable
    {
        return (new DateTimeImmutable('@' . $marca))->setTimezone(new DateTimeZone('UTC'));
    }
}
