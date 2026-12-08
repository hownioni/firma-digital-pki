<?php
declare(strict_types=1);

namespace App\Modelo;

use App\Pki\CertificadoX509;
use App\Pki\PkiException;

/**
 * Ciclo de vida del certificado de un usuario:
 * pendiente -> emitido | rechazado, y cualquiera -> reemplazado.
 */
class CertificadoUsuario
{
    public const PENDIENTE = 'pendiente';
    public const EMITIDO = 'emitido';
    public const RECHAZADO = 'rechazado';
    public const REEMPLAZADO = 'reemplazado';

    private ?int $id = null;
    private Usuario $usuario;
    private string $csrPem;
    private ?CertificadoX509 $certificado = null;
    private ?int $administradorId = null;
    private string $estado = self::PENDIENTE;
    private ?string $creadoEn = null;
    private ?string $emitidoEn = null;

    public function __construct(Usuario $usuario, string $csrPem)
    {
        $this->usuario = $usuario;
        $this->csrPem = $csrPem;
    }

    /** Registra el certificado firmado por el admin indicado. */
    public function emitir(CertificadoX509 $certificado, int $administradorId): void
    {
        if ($this->estado !== self::PENDIENTE) {
            throw new PkiException('Esta solicitud de certificado ya no está pendiente (estado: ' . $this->estado . ').');
        }
        $this->certificado = $certificado;
        $this->administradorId = $administradorId;
        $this->estado = self::EMITIDO;
    }

    public function rechazar(): void
    {
        if ($this->estado !== self::PENDIENTE) {
            throw new PkiException('Solo se puede rechazar una solicitud pendiente.');
        }
        $this->estado = self::RECHAZADO;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getUsuario(): Usuario { return $this->usuario; }
    public function setUsuario(Usuario $usuario): void { $this->usuario = $usuario; }

    public function getCsrPem(): string { return $this->csrPem; }
    public function setCsrPem(string $csrPem): void { $this->csrPem = $csrPem; }

    public function getCertificado(): ?CertificadoX509 { return $this->certificado; }
    public function setCertificado(?CertificadoX509 $certificado): void { $this->certificado = $certificado; }

    public function getAdministradorId(): ?int { return $this->administradorId; }
    public function setAdministradorId(?int $id): void { $this->administradorId = $id; }

    public function getEstado(): string { return $this->estado; }

    public function setEstado(string $estado): void
    {
        if (!in_array($estado, [self::PENDIENTE, self::EMITIDO, self::RECHAZADO, self::REEMPLAZADO], true)) {
            throw new PkiException('Estado de certificado desconocido: ' . $estado);
        }
        $this->estado = $estado;
    }

    public function getCreadoEn(): ?string { return $this->creadoEn; }
    public function setCreadoEn(?string $fecha): void { $this->creadoEn = $fecha; }

    public function getEmitidoEn(): ?string { return $this->emitidoEn; }
    public function setEmitidoEn(?string $fecha): void { $this->emitidoEn = $fecha; }

    public function toArray(): array
    {
        $identidad = $this->usuario->getIdentidad();
        return [
            'id'          => $this->id,
            'nombre'      => $identidad->getNombre(),
            'correo'      => $identidad->getCorreo(),
            'unidad'      => $identidad->getUnidad(),
            'estado'      => $this->estado,
            'creado_en'   => $this->creadoEn,
            'emitido_en'  => $this->emitidoEn,
            'certificado' => $this->certificado?->describir(),
        ];
    }
}
