<?php
declare(strict_types=1);

namespace App\Pki;

/**
 * Verifica la cadena de confianza (sección 5 de la guía) de un
 * certificado de usuario contra el certificado raíz del administrador:
 *   1. la raíz es válida contra sí misma (autofirmada);
 *   2. el certificado del usuario fue firmado por la raíz;
 *   3. el certificado del usuario está vigente.
 */
class VerificadorCadena
{
    private ?CertificadoX509 $raiz;

    public function __construct(?CertificadoX509 $raiz)
    {
        $this->raiz = $raiz;
    }

    public function getRaiz(): ?CertificadoX509 { return $this->raiz; }
    public function setRaiz(?CertificadoX509 $raiz): void { $this->raiz = $raiz; }

    public function verificar(CertificadoX509 $certificado): ResultadoVerificacion
    {
        if ($this->raiz === null) {
            return (new ResultadoVerificacion(ResultadoVerificacion::ERROR, 'No hay certificado de administrador contra el cual comparar.'))
                ->agregarComprobacion('Raíz disponible', false, 'Genera el certificado de administrador primero.');
        }

        $resultado = new ResultadoVerificacion(ResultadoVerificacion::VALIDA, 'El certificado fue emitido por el administrador vigente.');

        $raizOk = $this->raiz->esAutofirmado();
        $resultado->agregarComprobacion(
            'La raíz es autofirmada',
            $raizOk,
            $raizOk ? 'El certificado del admin se verifica con su propia llave.' : 'El certificado del admin no se verifica contra sí mismo.'
        );

        $firmadoOk = $certificado->fueFirmadoPor($this->raiz);
        $resultado->agregarComprobacion(
            'Firmado por el administrador',
            $firmadoOk,
            $firmadoOk
                ? 'La firma del certificado se verifica con la llave pública del admin.'
                : 'La firma del certificado NO se verifica con la llave pública del admin vigente (emisor declarado: ' . $certificado->getEmisor()->getNombre() . ').'
        );

        $vigenteOk = $certificado->estaVigente();
        $resultado->agregarComprobacion(
            'Certificado vigente',
            $vigenteOk,
            'Válido del ' . $certificado->getValidoDesde()->format('d/m/Y') . ' al ' . $certificado->getValidoHasta()->format('d/m/Y') . '.'
        );

        if (!$raizOk || !$firmadoOk || !$vigenteOk) {
            $resultado->setEstado(ResultadoVerificacion::INVALIDA);
            $resultado->setMensaje(match (true) {
                !$firmadoOk => 'El certificado NO fue emitido por el administrador vigente.',
                !$vigenteOk => 'El certificado está fuera de su periodo de vigencia.',
                default     => 'El certificado raíz del administrador no es válido.',
            });
        }
        return $resultado;
    }
}
