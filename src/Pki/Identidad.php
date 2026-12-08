<?php
declare(strict_types=1);

namespace App\Pki;

/**
 * Datos de identidad de un titular: los campos del "Distinguished Name"
 * (DN) que se escriben dentro del CSR y del certificado.
 */
class Identidad
{
    public const PAIS_DEFAULT = 'MX';
    public const ESTADO_DEFAULT = 'Chiapas';
    public const LOCALIDAD_DEFAULT = 'Tuxtla Gutierrez';
    public const ORGANIZACION_DEFAULT = 'Instituto Tecnológico de Tuxtla Gutiérrez';

    private string $nombre = '';
    private string $correo = '';
    private string $unidad = '';
    private string $organizacion = self::ORGANIZACION_DEFAULT;
    private string $localidad = self::LOCALIDAD_DEFAULT;
    private string $estado = self::ESTADO_DEFAULT;
    private string $pais = self::PAIS_DEFAULT;

    public function getNombre(): string { return $this->nombre; }
    public function getCorreo(): string { return $this->correo; }
    public function getUnidad(): string { return $this->unidad; }
    public function getOrganizacion(): string { return $this->organizacion; }
    public function getLocalidad(): string { return $this->localidad; }
    public function getEstado(): string { return $this->estado; }
    public function getPais(): string { return $this->pais; }

    public function setNombre(string $nombre): self
    {
        $this->nombre = $this->requerido($nombre, 'el nombre', 120);
        return $this;
    }

    public function setCorreo(string $correo): self
    {
        $correo = strtolower(trim($correo));
        if (filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            throw new PkiException('El correo "' . $correo . '" no tiene un formato válido (ejemplo: nombre@tuxtla.tecnm.mx).');
        }
        $this->correo = $correo;
        return $this;
    }

    public function setUnidad(string $unidad): self
    {
        $this->unidad = $this->requerido($unidad, 'el área o departamento', 120);
        return $this;
    }

    public function setOrganizacion(string $organizacion): self
    {
        $this->organizacion = $this->requerido($organizacion, 'la organización', 160);
        return $this;
    }

    public function setLocalidad(string $localidad): self
    {
        $this->localidad = $this->requerido($localidad, 'la ciudad', 120);
        return $this;
    }

    public function setEstado(string $estado): self
    {
        $this->estado = $this->requerido($estado, 'el estado', 120);
        return $this;
    }

    public function setPais(string $pais): self
    {
        $pais = strtoupper(trim($pais));
        if (!preg_match('/^[A-Z]{2}$/', $pais)) {
            throw new PkiException('El país debe ser un código de dos letras, por ejemplo MX.');
        }
        $this->pais = $pais;
        return $this;
    }

    /** Arreglo con las llaves que espera openssl_csr_new(). */
    public function toDn(): array
    {
        return [
            'countryName'            => $this->pais,
            'stateOrProvinceName'    => $this->estado,
            'localityName'           => $this->localidad,
            'organizationName'       => $this->organizacion,
            'organizationalUnitName' => $this->unidad,
            'commonName'             => $this->nombre,
            'emailAddress'           => $this->correo,
        ];
    }

    /** Reconstruye la identidad a partir del "subject" de openssl_x509_parse(). */
    public function cargarDesdeDn(array $dn): self
    {
        $this->nombre = (string) ($dn['CN'] ?? '');
        $this->correo = strtolower((string) ($dn['emailAddress'] ?? ''));
        $this->unidad = (string) ($dn['OU'] ?? '');
        $this->organizacion = (string) ($dn['O'] ?? '');
        $this->localidad = (string) ($dn['L'] ?? '');
        $this->estado = (string) ($dn['ST'] ?? '');
        $this->pais = (string) ($dn['C'] ?? '');
        return $this;
    }

    /** Nombre amigable para nombrar archivos descargados: "juan_perez". */
    public function getSlug(): string
    {
        $texto = strtr(mb_strtolower($this->nombre), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        $texto = preg_replace('/[^a-z0-9]+/', '_', $texto) ?? '';
        return trim($texto, '_') ?: 'titular';
    }

    private function requerido(string $valor, string $campo, int $maximo): string
    {
        $valor = trim($valor);
        if ($valor === '') {
            throw new PkiException('Falta capturar ' . $campo . '.');
        }
        if (mb_strlen($valor) > $maximo) {
            throw new PkiException('El campo ' . $campo . ' admite como máximo ' . $maximo . ' caracteres.');
        }
        return $valor;
    }
}
