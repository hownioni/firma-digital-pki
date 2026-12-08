<?php
declare(strict_types=1);

namespace App\Datos;

use App\Modelo\CertificadoUsuario;
use App\Modelo\Usuario;
use App\Pki\CertificadoX509;

class CertificadoRepositorio extends Repositorio
{
    private const SELECT = 'SELECT c.*, u.nombre, u.correo, u.unidad, u.organizacion, u.localidad, u.estado AS estado_dn, u.pais
                            FROM certificado_usuario c JOIN usuario u ON u.id = c.usuario_id';

    public function buscarPorId(int $id): ?CertificadoUsuario
    {
        $fila = $this->ejecutar(self::SELECT . ' WHERE c.id = ?', [$id])->fetch();
        return $fila ? $this->mapear($fila) : null;
    }

    /** @return list<CertificadoUsuario> */
    public function listarPendientes(): array
    {
        $filas = $this->ejecutar(self::SELECT . " WHERE c.estado = 'pendiente' ORDER BY c.creado_en, c.id")->fetchAll();
        return array_map(fn (array $f) => $this->mapear($f), $filas);
    }

    /** @return list<CertificadoUsuario> historial del usuario, el más reciente primero */
    public function listarPorCorreo(string $correo): array
    {
        $filas = $this->ejecutar(self::SELECT . ' WHERE u.correo = ? ORDER BY c.id DESC', [strtolower(trim($correo))])->fetchAll();
        return array_map(fn (array $f) => $this->mapear($f), $filas);
    }

    public function contarPorEstado(string $estado): int
    {
        return (int) $this->ejecutar('SELECT COUNT(*) FROM certificado_usuario WHERE estado = ?', [$estado])->fetchColumn();
    }

    /** Certificados emitidos por un certificado raíz concreto (los que siguen en su cadena). */
    public function contarEmitidosPor(int $administradorId): int
    {
        return (int) $this->ejecutar(
            "SELECT COUNT(*) FROM certificado_usuario WHERE estado = 'emitido' AND administrador_id = ?",
            [$administradorId]
        )->fetchColumn();
    }

    public function insertar(CertificadoUsuario $certificado): void
    {
        $this->ejecutar(
            'INSERT INTO certificado_usuario (usuario_id, csr_pem, estado) VALUES (?, ?, ?)',
            [$certificado->getUsuario()->getId(), $certificado->getCsrPem(), $certificado->getEstado()]
        );
        $certificado->setId($this->ultimoId());
    }

    /** Guarda el resultado de emitir o rechazar. */
    public function actualizar(CertificadoUsuario $certificado): void
    {
        $x509 = $certificado->getCertificado();
        $this->ejecutar(
            'UPDATE certificado_usuario
                SET estado = :estado, administrador_id = :admin, certificado_pem = :pem,
                    numero_serie = :serie, huella_sha256 = :huella,
                    emitido_en = IF(:emitido, NOW(), emitido_en)
              WHERE id = :id',
            [
                'estado'  => $certificado->getEstado(),
                'admin'   => $certificado->getAdministradorId(),
                'pem'     => $x509?->getPem(),
                'serie'   => $x509?->getNumeroSerie(),
                'huella'  => $x509?->getHuella(),
                'emitido' => $certificado->getEstado() === CertificadoUsuario::EMITIDO ? 1 : 0,
                'id'      => $certificado->getId(),
            ]
        );
    }

    /** Al regenerar: lo pendiente o emitido de este usuario queda reemplazado. */
    public function reemplazarVigentes(int $usuarioId): int
    {
        return $this->ejecutar(
            "UPDATE certificado_usuario SET estado = 'reemplazado'
              WHERE usuario_id = ? AND estado IN ('pendiente', 'emitido')",
            [$usuarioId]
        )->rowCount();
    }

    private function mapear(array $fila): CertificadoUsuario
    {
        $usuario = new Usuario($this->identidadDesdeFila(['estado' => $fila['estado_dn']] + $fila));
        $usuario->setId((int) $fila['usuario_id']);

        $certificado = new CertificadoUsuario($usuario, $fila['csr_pem']);
        $certificado->setId((int) $fila['id']);
        $certificado->setEstado($fila['estado']);
        $certificado->setAdministradorId($fila['administrador_id'] !== null ? (int) $fila['administrador_id'] : null);
        $certificado->setCertificado($fila['certificado_pem'] !== null ? new CertificadoX509($fila['certificado_pem']) : null);
        $certificado->setCreadoEn($fila['creado_en']);
        $certificado->setEmitidoEn($fila['emitido_en']);
        return $certificado;
    }
}
