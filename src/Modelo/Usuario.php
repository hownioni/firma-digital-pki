<?php
declare(strict_types=1);

namespace App\Modelo;

use App\Pki\Identidad;

/** Titular de certificados de usuario. */
class Usuario
{
    private ?int $id = null;
    private Identidad $identidad;

    public function __construct(Identidad $identidad)
    {
        $this->identidad = $identidad;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getIdentidad(): Identidad { return $this->identidad; }
    public function setIdentidad(Identidad $identidad): void { $this->identidad = $identidad; }
}
