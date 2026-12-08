<?php
declare(strict_types=1);

namespace App\Http;

use JsonSerializable;

/**
 * Archivo que se entrega al navegador dentro de una respuesta JSON para
 * que el JavaScript lo descargue. Así la llave privada viaja directo al
 * equipo del titular y nunca se escribe en el servidor.
 */
class ArchivoDescarga implements JsonSerializable
{
    private string $nombre;
    private string $contenido;
    private string $descripcion;

    public function __construct(string $nombre, string $contenido, string $descripcion)
    {
        $this->nombre = $nombre;
        $this->contenido = $contenido;
        $this->descripcion = $descripcion;
    }

    public function getNombre(): string { return $this->nombre; }
    public function getContenido(): string { return $this->contenido; }
    public function getDescripcion(): string { return $this->descripcion; }

    public function jsonSerialize(): array
    {
        return ['nombre' => $this->nombre, 'contenido' => $this->contenido, 'descripcion' => $this->descripcion];
    }
}
