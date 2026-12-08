<?php
declare(strict_types=1);

namespace App\Http;

/**
 * Respuesta HTTP: JSON para la API o un archivo para descargar.
 */
class Respuesta
{
    private int $codigo;
    private array $encabezados;
    private string $cuerpo;

    public function __construct(int $codigo, array $encabezados, string $cuerpo)
    {
        $this->codigo = $codigo;
        $this->encabezados = $encabezados;
        $this->cuerpo = $cuerpo;
    }

    public static function json(array $datos, int $codigo = 200): self
    {
        return new self(
            $codigo,
            ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store'],
            (string) json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    public static function exito(string $mensaje, array $datos = []): self
    {
        return self::json(['ok' => true, 'mensaje' => $mensaje] + $datos);
    }

    /** $clave permite al navegador reaccionar distinto según el tipo de error. */
    public static function error(string $mensaje, int $codigo = 422, string $clave = 'error'): self
    {
        return self::json(['ok' => false, 'error' => $clave, 'mensaje' => $mensaje], $codigo);
    }

    public static function archivo(string $nombre, string $contenido, string $tipo): self
    {
        return new self(200, [
            'Content-Type'        => $tipo,
            'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
            'Cache-Control'       => 'no-store',
        ], $contenido);
    }

    public function getCodigo(): int { return $this->codigo; }
    public function getCuerpo(): string { return $this->cuerpo; }
    public function getEncabezados(): array { return $this->encabezados; }

    public function enviar(): void
    {
        http_response_code($this->codigo);
        foreach ($this->encabezados as $nombre => $valor) {
            header($nombre . ': ' . $valor);
        }
        echo $this->cuerpo;
    }
}
