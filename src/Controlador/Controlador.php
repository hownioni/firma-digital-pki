<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Datos\AdministradorRepositorio;
use App\Http\Peticion;
use App\Modelo\Administrador;
use App\Pki\Identidad;
use App\Pki\PkiException;

/**
 * Base de los controladores: lo que comparten los paneles (leer los datos
 * de identidad del formulario y obtener el certificado raíz vigente).
 */
abstract class Controlador
{
    private AdministradorRepositorio $administradores;

    public function __construct(AdministradorRepositorio $administradores)
    {
        $this->administradores = $administradores;
    }

    protected function getAdministradores(): AdministradorRepositorio
    {
        return $this->administradores;
    }

    protected function identidadDesdeFormulario(Peticion $peticion): Identidad
    {
        return (new Identidad())
            ->setNombre($peticion->campo('nombre'))
            ->setCorreo($peticion->campo('correo'))
            ->setUnidad($peticion->campo('unidad'))
            ->setOrganizacion($peticion->campo('organizacion', Identidad::ORGANIZACION_DEFAULT))
            ->setLocalidad($peticion->campo('localidad', Identidad::LOCALIDAD_DEFAULT))
            ->setEstado($peticion->campo('estado', Identidad::ESTADO_DEFAULT))
            ->setPais($peticion->campo('pais', Identidad::PAIS_DEFAULT));
    }

    /** El certificado raíz vigente; si no existe, un error que explica qué hacer. */
    protected function adminRequerido(): Administrador
    {
        $admin = $this->administradores->buscarActivo();
        if ($admin === null) {
            throw new PkiException('Todavía no existe un certificado de administrador. El administrador debe generarlo primero en su panel; sin él nadie puede firmar tu certificado.');
        }
        return $admin;
    }
}
