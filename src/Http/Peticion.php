<?php
declare(strict_types=1);

namespace App\Http;

use App\Pki\PkiException;

/**
 * Acceso ordenado a los datos de la petición ($_GET, $_POST, $_FILES).
 */
class Peticion
{
    private const TAMANO_MAXIMO_ARCHIVO = 64 * 1024; // un PEM pesa ~2 KB

    private array $consulta;
    private array $formulario;
    private array $archivos;
    private string $metodo;

    public function __construct(array $consulta, array $formulario, array $archivos, string $metodo)
    {
        $this->consulta = $consulta;
        $this->formulario = $formulario;
        $this->archivos = $archivos;
        $this->metodo = strtoupper($metodo);
    }

    public static function desdeGlobales(): self
    {
        return new self($_GET, $_POST, $_FILES, $_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function getMetodo(): string { return $this->metodo; }

    public function consulta(string $nombre, string $defecto = ''): string
    {
        $valor = $this->consulta[$nombre] ?? $defecto;
        return is_string($valor) ? $valor : $defecto;
    }

    public function campo(string $nombre, string $defecto = ''): string
    {
        $valor = $this->formulario[$nombre] ?? $defecto;
        return is_string($valor) ? $valor : $defecto;
    }

    /** @return list<int> */
    public function listaEnteros(string $nombre): array
    {
        $valores = $this->formulario[$nombre] ?? [];
        $valores = is_array($valores) ? $valores : [$valores];
        return array_values(array_filter(array_map('intval', $valores), static fn (int $v) => $v > 0));
    }

    public function confirmado(string $nombre = 'confirmar'): bool
    {
        return $this->campo($nombre) === '1';
    }

    /**
     * Lee el contenido de un archivo subido. El archivo temporal lo crea y
     * lo borra PHP al terminar la petición; aquí solo se lee a memoria.
     */
    public function contenidoArchivo(string $nombre, string $descripcion): string
    {
        $archivo = $this->archivos[$nombre] ?? null;
        if (!is_array($archivo) || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new PkiException('Falta seleccionar ' . $descripcion . '.');
        }
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new PkiException('No se pudo recibir ' . $descripcion . ' (código de error ' . $archivo['error'] . '). Intenta de nuevo.');
        }
        if ($archivo['size'] > self::TAMANO_MAXIMO_ARCHIVO) {
            throw new PkiException('El archivo de ' . $descripcion . ' es demasiado grande; ¿seguro que es el correcto?');
        }
        if (!is_uploaded_file($archivo['tmp_name'])) {
            throw new PkiException('El archivo de ' . $descripcion . ' no llegó correctamente.');
        }
        return (string) file_get_contents($archivo['tmp_name']);
    }
}
