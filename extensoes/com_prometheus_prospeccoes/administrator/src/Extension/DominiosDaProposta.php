<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os domínios da Proposta, do aceite e do encerramento sem conversão (etapas 5 a 7) para a semente das Prospecções,
 * com os valores e a ordem da versão congelada. O tipo da evidência do aceite é protegido: o aceite só vale por e-mail
 * ou ata (RN-77); o tipo do parceiro de PD&I, não. Das causas da não conversão, as que a decisão da Coordenação que
 * encerra sugere ("Fora de perfil" e "Outro") são protegidas.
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

    /** O domínio da causa principal do encerramento sem conversão (RN-21). */
    public const DO_ENCERRAMENTO = [
        'motivo_nao_conversao' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CAUSA', [
            'preco_orcamento'                    => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CAUSA_PRECO_ORCAMENTO', false],
            'prazo'                              => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CAUSA_PRAZO', false],
            'escopo_solucao_tecnica'             => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CAUSA_ESCOPO', false],
            'concorrente_ou_solucao_alternativa' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CAUSA_CONCORRENTE', false],
            'fonte_de_recurso_nao_obtida'        => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CAUSA_SEM_FONTE', false],
            'mudanca_de_prioridade_do_cliente'   => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CAUSA_PRIORIDADE', false],
            'sem_retorno'                        => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CAUSA_SEM_RETORNO', false],
            'capacidade_do_isi'                  => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CAUSA_CAPACIDADE', false],
            'fora_de_perfil'                     => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CAUSA_FORA_DE_PERFIL', true],
            'outro'                              => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CAUSA_OUTRO', true],
        ]],
    ];
}
