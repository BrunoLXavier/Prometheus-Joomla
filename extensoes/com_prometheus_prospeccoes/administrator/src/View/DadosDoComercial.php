<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A seção Comercial dos dados da prospecção, só para leitura (DadosDaProspeccao): a contratação pelo nome do valor
 * no domínio, o Agente da DICAP e cada fonte de receita com o valor na moeda em que foi digitado.
 */
final class DadosDoComercial
{
    /**
     * @return  list<array{0: string, 1: string}>
     */
    public static function de(\stdClass $item): array
    {
        $fontes = [];

        foreach ((array) ($item->fontes ?? []) as $linha) {
            $fontes[] = DadosDaProspeccao::dominio('fonte_receita', $linha['fonte'] ?? '') . ': '
                . DadosDaSolucaoTecnica::dinheiro($linha['valor'] ?? '');
        }

        return [
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_CONTRATACAO_LABEL',
                DadosDaProspeccao::dominio('modelo_contratacao', $item->contratacao),
            ],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_AGENTE_DICAP_LABEL',
                DadosDaProspeccao::colaborador((int) $item->agente_dicap_id),
            ],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_FONTES_LABEL',
                $fontes === [] ? DadosDaProspeccao::texto('') : implode('<br>', $fontes),
            ],
        ];
    }
}
