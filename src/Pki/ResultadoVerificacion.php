<?php
declare(strict_types=1);

namespace App\Pki;

use JsonSerializable;

/**
 * Resultado de una verificación: si pasó, un mensaje resumido y la lista
 * de comprobaciones individuales que se hicieron (para mostrar el detalle).
 */
class ResultadoVerificacion implements JsonSerializable
{
    public const VALIDA = 'valida';
    public const INVALIDA = 'invalida';
    public const ERROR = 'error';

    private string $estado;
    private string $mensaje;
    /** @var list<array{nombre: string, ok: bool, detalle: string}> */
    private array $comprobaciones = [];

    public function __construct(string $estado, string $mensaje)
    {
        $this->estado = $estado;
        $this->mensaje = $mensaje;
    }

    public function getEstado(): string { return $this->estado; }
    public function getMensaje(): string { return $this->mensaje; }
    public function getComprobaciones(): array { return $this->comprobaciones; }
    public function esValida(): bool { return $this->estado === self::VALIDA; }

    public function setEstado(string $estado): self
    {
        $this->estado = $estado;
        return $this;
    }

    public function setMensaje(string $mensaje): self
    {
        $this->mensaje = $mensaje;
        return $this;
    }

    public function agregarComprobacion(string $nombre, bool $ok, string $detalle): self
    {
        $this->comprobaciones[] = ['nombre' => $nombre, 'ok' => $ok, 'detalle' => $detalle];
        return $this;
    }

    public function jsonSerialize(): array
    {
        return [
            'estado'         => $this->estado,
            'valida'         => $this->esValida(),
            'mensaje'        => $this->mensaje,
            'comprobaciones' => $this->comprobaciones,
        ];
    }
}
