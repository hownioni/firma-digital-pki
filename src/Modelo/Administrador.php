<?php
declare(strict_types=1);

namespace App\Modelo;

use App\Pki\CertificadoX509;
use App\Pki\Identidad;

/**
 * Registro de un certificado raíz del administrador. Nunca contiene la
 * llave privada: solo la identidad y el certificado (público).
 */
class Administrador
{
    private ?int $id = null;
    private Identidad $identidad;
    private CertificadoX509 $certificado;
    private bool $activo = true;
    private ?string $creadoEn = null;

    public function __construct(Identidad $identidad, CertificadoX509 $certificado)
    {
        $this->identidad = $identidad;
        $this->certificado = $certificado;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getIdentidad(): Identidad { return $this->identidad; }
    public function setIdentidad(Identidad $identidad): void { $this->identidad = $identidad; }

    public function getCertificado(): CertificadoX509 { return $this->certificado; }
    public function setCertificado(CertificadoX509 $certificado): void { $this->certificado = $certificado; }

    public function isActivo(): bool { return $this->activo; }
    public function setActivo(bool $activo): void { $this->activo = $activo; }

    public function getCreadoEn(): ?string { return $this->creadoEn; }
    public function setCreadoEn(?string $creadoEn): void { $this->creadoEn = $creadoEn; }

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'nombre'      => $this->identidad->getNombre(),
            'correo'      => $this->identidad->getCorreo(),
            'unidad'      => $this->identidad->getUnidad(),
            'activo'      => $this->activo,
            'creado_en'   => $this->creadoEn,
            'certificado' => $this->certificado->describir(),
        ];
    }
}
