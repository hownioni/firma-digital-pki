<?php
declare(strict_types=1);

namespace App;

use App\Controlador\AdminControlador;
use App\Controlador\SolicitudControlador;
use App\Controlador\UsuarioControlador;
use App\Datos\AdministradorRepositorio;
use App\Datos\BaseDatosException;
use App\Datos\CertificadoRepositorio;
use App\Datos\Database;
use App\Datos\SolicitudRepositorio;
use App\Datos\UsuarioRepositorio;
use App\Http\Peticion;
use App\Http\Respuesta;
use App\Pki\PkiException;
use PDOException;
use Throwable;

/**
 * Arma los objetos (conexión, repositorios, controladores) y despacha
 * cada acción de la API al método que le corresponde.
 */
class Aplicacion
{
    private AdminControlador $admin;
    private UsuarioControlador $usuario;
    private SolicitudControlador $solicitud;

    public function __construct(array $configuracion)
    {
        $database = new Database($configuracion['db']);
        $administradores = new AdministradorRepositorio($database);
        $usuarios = new UsuarioRepositorio($database);
        $certificados = new CertificadoRepositorio($database);

        $this->admin = new AdminControlador($database, $administradores, $certificados);
        $this->usuario = new UsuarioControlador($database, $administradores, $usuarios, $certificados);
        $this->solicitud = new SolicitudControlador($administradores, new SolicitudRepositorio($database), $usuarios);
    }

    /** Tabla de rutas: acción => [método HTTP, callable]. */
    private function rutas(Peticion $p): array
    {
        return [
            'admin.estado'         => ['GET',  fn () => $this->admin->estado()],
            'admin.generar'        => ['POST', fn () => $this->admin->generar($p)],
            'admin.certificado'    => ['GET',  fn () => $this->admin->descargarCertificado()],
            'admin.pendientes'     => ['GET',  fn () => $this->admin->pendientes()],
            'admin.aprobar'        => ['POST', fn () => $this->admin->aprobar($p)],
            'admin.rechazar'       => ['POST', fn () => $this->admin->rechazar($p)],
            'usuario.generar'      => ['POST', fn () => $this->usuario->generar($p)],
            'usuario.consultar'    => ['GET',  fn () => $this->usuario->consultar($p)],
            'usuario.certificado'  => ['GET',  fn () => $this->usuario->descargarCertificado($p)],
            'solicitud.enviar'     => ['POST', fn () => $this->solicitud->enviar($p)],
            'solicitud.listar'     => ['GET',  fn () => $this->solicitud->listar()],
        ];
    }

    public function atender(Peticion $peticion): Respuesta
    {
        $rutas = $this->rutas($peticion);
        $accion = $peticion->consulta('accion');
        if (!isset($rutas[$accion])) {
            return Respuesta::error('La acción solicitada no existe.', 404, 'no_encontrado');
        }
        [$metodo, $manejador] = $rutas[$accion];
        if ($peticion->getMetodo() !== $metodo) {
            return Respuesta::error('Método no permitido para esta acción.', 405, 'metodo');
        }

        try {
            return $manejador();
        } catch (PkiException $e) {
            return Respuesta::error($e->getMessage(), 422);
        } catch (BaseDatosException $e) {
            return Respuesta::error($e->getMessage(), 503, 'base_de_datos');
        } catch (PDOException $e) {
            // Solo se registra el error de SQL, nunca los datos de la petición
            // (podrían incluir una llave privada).
            error_log('[firma-digital] ' . $accion . ': ' . $e->getMessage());
            return Respuesta::error('La base de datos no pudo completar la operación. Inténtalo de nuevo.', 500, 'base_de_datos');
        } catch (Throwable $e) {
            error_log('[firma-digital] ' . $accion . ': ' . get_class($e) . ' en ' . $e->getFile() . ':' . $e->getLine());
            return Respuesta::error('Ocurrió un error inesperado en el servidor. Inténtalo de nuevo.', 500);
        }
    }
}
