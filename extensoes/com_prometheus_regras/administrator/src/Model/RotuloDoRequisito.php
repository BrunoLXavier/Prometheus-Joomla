<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Como a lista das dispensas nomeia o requisito: "código · transição", e a transição removida do fluxo pelo número.
 */
final class RotuloDoRequisito
{
    /**
     * @param   object              $linha       Com codigo e transicao_id.
     * @param   array<int, string>  $transicoes  Transição => "Fluxo: transição" (OrigensDosRequisitos).
     */
    public static function de(object $linha, array $transicoes): string
    {
        $transicao = (int) $linha->transicao_id;

        return Text::sprintf(
            'COM_PROMETHEUS_REGRAS_REQUISITO_DA_TRANSICAO',
            (string) $linha->codigo,
            $transicoes[$transicao] ?? Text::sprintf('COM_PROMETHEUS_REGRAS_TRANSICAO_REMOVIDA', $transicao)
        );
    }
}
