<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os domínios da Proposta e do aceite (etapas 5 e 6) para a semente das Prospecções, com os valores e a ordem da
 * versão congelada. O tipo da evidência do aceite é protegido: o aceite só vale por e-mail ou ata (RN-77); o tipo do
 * parceiro de PD&I, não.
 */
final class DominiosDaProposta
{
    /** Domínio => [nome, valores (código => [nome, protegido])]. */
    public const DOMINIOS = [
        'tipo_parceiro_pdi'     => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_TIPO_PARCEIRO', [
            'isi_de_outro_dr'   => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_TIPO_PARCEIRO_ISI_DE_OUTRO_DR', false],
            'outra_instituicao' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_TIPO_PARCEIRO_OUTRA_INSTITUICAO', false],
        ]],
        'tipo_evidencia_aceite' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_EVIDENCIA', [
            'email' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_EVIDENCIA_EMAIL', true],
            'ata'   => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_EVIDENCIA_ATA', true],
        ]],
    ];
}
