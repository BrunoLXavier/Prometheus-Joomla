<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O domínio do checklist de handoff (D-15, RN-40) para a semente das Prospecções, com os códigos e a ordem da versão
 * congelada. Só o responsável pela execução delegado é protegido: o código o trata à parte (a delegação aceita o
 * cumpre); os outros o Administrador renomeia, reordena, inativa e acrescenta. Os nomes vêm do mockup aprovado, e os
 * semeados têm a explicação do quadro no idioma, com a chave do nome e _EXPLICACAO.
 */
final class DominiosDaAceita
{
    public const HANDOFF = 'item_handoff';

    /** Domínio => [nome, valores (código => [nome, protegido])]. */
    public const DOMINIOS = [
        self::HANDOFF => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_HANDOFF', [
            'responsavel_delegado'   => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_HANDOFF_RESPONSAVEL', true],
            'contrato_arquivado'     => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_HANDOFF_CONTRATO', false],
            'entrega_ao_responsavel' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_HANDOFF_ENTREGAS', false],
            'financeiro_informado'   => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_HANDOFF_FINANCEIRO', false],
            'pmo_informado'          => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_HANDOFF_PMO', false],
            'pi_sinalizado_ao_nit'   => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_HANDOFF_PI', false],
            'kickoff_agendado'       => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_HANDOFF_KICKOFF', false],
        ]],
    ];

    /**
     * @return  string  A chave do nome do item semeado; '' para o que o Administrador criou.
     */
    public static function nome(string $item): string
    {
        return self::DOMINIOS[self::HANDOFF][1][$item][0] ?? '';
    }
}
