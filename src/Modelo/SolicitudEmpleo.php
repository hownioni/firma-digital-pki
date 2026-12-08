<?php
declare(strict_types=1);

namespace App\Modelo;

use App\Pki\CertificadoX509;
use App\Pki\PkiException;

/**
 * Solicitud de empleo firmada. La "cadena original" se arma siempre con
 * cadenaOriginal(): la misma función se usa al firmar y al verificar, así
 * que si alguien cambia un dato en la base de datos la firma deja de
 * coincidir.
 */
class SolicitudEmpleo
{
    private ?int $id = null;
    private ?int $usuarioId = null;
    private string $nombre = '';
    private string $correo = '';
    private string $telefono = '';
    private string $puesto = '';
    private string $experiencia = '';
    private string $fechaFirma = '';
    private string $firmaHex = '';
    private ?CertificadoX509 $certificado = null;
    private ?string $creadoEn = null;

    /**
     * Formato: ||puesto|nombre|correo|telefono|experiencia|fecha||
     * Los saltos de línea se normalizan a \n para que la cadena sea la
     * misma sin importar el sistema operativo del navegador.
     */
    public function cadenaOriginal(): string
    {
        $campos = [$this->puesto, $this->nombre, $this->correo, $this->telefono, $this->experiencia, $this->fechaFirma];
        $campos = array_map(static fn (string $c): string => str_replace('|', '/', $c), $campos);
        return '||' . implode('|', $campos) . '||';
    }

    /**
     * Carga los valores tal como vienen de la base de datos, sin validar ni
     * recortar: la verificación debe usar exactamente lo que está guardado,
     * para que cualquier alteración (aunque sea un espacio) se detecte.
     */
    public function hidratar(array $fila): void
    {
        $this->id = (int) $fila['id'];
        $this->usuarioId = $fila['usuario_id'] !== null ? (int) $fila['usuario_id'] : null;
        $this->nombre = (string) $fila['nombre'];
        $this->correo = (string) $fila['correo'];
        $this->telefono = (string) $fila['telefono'];
        $this->puesto = (string) $fila['puesto'];
        $this->experiencia = (string) $fila['experiencia'];
        $this->fechaFirma = (string) $fila['fecha_firma'];
        $this->firmaHex = (string) $fila['firma_hex'];
        $this->creadoEn = $fila['creado_en'] ?? null;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getUsuarioId(): ?int { return $this->usuarioId; }
    public function setUsuarioId(?int $usuarioId): void { $this->usuarioId = $usuarioId; }

    public function getNombre(): string { return $this->nombre; }
    public function setNombre(string $nombre): void { $this->nombre = $this->texto($nombre, 'tu nombre completo', 120); }

    public function getCorreo(): string { return $this->correo; }
    public function setCorreo(string $correo): void
    {
        $correo = strtolower(trim($correo));
        if (filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            throw new PkiException('Escribe un correo válido para la solicitud.');
        }
        $this->correo = $correo;
    }

    public function getTelefono(): string { return $this->telefono; }
    public function setTelefono(string $telefono): void
    {
        $telefono = trim($telefono);
        if (!preg_match('/^[0-9 +()\-]{7,20}$/', $telefono)) {
            throw new PkiException('El teléfono solo admite dígitos, espacios, +, ( ) y guiones (7 a 20 caracteres).');
        }
        $this->telefono = $telefono;
    }

    public function getPuesto(): string { return $this->puesto; }
    public function setPuesto(string $puesto): void { $this->puesto = $this->texto($puesto, 'el puesto que solicitas', 120); }

    public function getExperiencia(): string { return $this->experiencia; }
    public function setExperiencia(string $experiencia): void
    {
        $this->experiencia = $this->texto(str_replace(["\r\n", "\r"], "\n", $experiencia), 'tu experiencia', 2000);
    }

    public function getFechaFirma(): string { return $this->fechaFirma; }
    public function setFechaFirma(string $fecha): void { $this->fechaFirma = $fecha; }

    public function getFirmaHex(): string { return $this->firmaHex; }
    public function setFirmaHex(string $firmaHex): void { $this->firmaHex = $firmaHex; }

    public function getCertificado(): CertificadoX509
    {
        if ($this->certificado === null) {
            throw new PkiException('La solicitud no tiene certificado adjunto.');
        }
        return $this->certificado;
    }
    public function setCertificado(CertificadoX509 $certificado): void { $this->certificado = $certificado; }

    public function getCreadoEn(): ?string { return $this->creadoEn; }
    public function setCreadoEn(?string $creadoEn): void { $this->creadoEn = $creadoEn; }

    public function toArray(): array
    {
        return [
            'id'              => $this->id,
            'nombre'          => $this->nombre,
            'correo'          => $this->correo,
            'telefono'        => $this->telefono,
            'puesto'          => $this->puesto,
            'experiencia'     => $this->experiencia,
            'fecha_firma'     => $this->fechaFirma,
            'cadena_original' => $this->cadenaOriginal(),
            'firma_hex'       => $this->firmaHex,
            'certificado'     => $this->certificado?->describir(),
        ];
    }

    private function texto(string $valor, string $campo, int $maximo): string
    {
        $valor = trim($valor);
        if ($valor === '') {
            throw new PkiException('Falta capturar ' . $campo . '.');
        }
        if (mb_strlen($valor) > $maximo) {
            throw new PkiException('El campo "' . $campo . '" admite como máximo ' . $maximo . ' caracteres.');
        }
        return $valor;
    }
}
