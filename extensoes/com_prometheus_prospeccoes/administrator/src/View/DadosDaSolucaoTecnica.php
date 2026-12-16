<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroNaTela;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Campo\NumeroNoIdioma;
use Prometheus\Biblioteca\Valor\Moeda;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A seção Solução técnica dos dados da prospecção, só para leitura (DadosDaProspeccao).
 */
final class DadosDaSolucaoTecnica
{
    /**
     * A Solução técnica: cada faixa na moeda em que foi digitada (com a cotação, fora da base), o Valor calculado e
     * os outros campos.
     *
     * @return  list<array{0: string, 1: string}>
     */
    public static function de(\stdClass $item): array
    {
        $componente = Factory::getApplication()->bootComponent('com_prometheus_prospeccoes');
        $valor      = $componente instanceof ProspeccoesComponent
            ? (string) ($componente->solucaoNaTela()->doId((int) $item->id)['valor'] ?? '') : '';

        return [
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_FAIXA_MINIMA_LABEL', self::dinheiro($item->faixa_minima ?? '')],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_FAIXA_MAXIMA_LABEL', self::dinheiro($item->faixa_maxima ?? '')],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_VALOR_LABEL',
                DadosDaProspeccao::texto($valor ?: Text::_('COM_PROMETHEUS_PROSPECCOES_VALOR_A_CALCULAR')),
            ],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_PRAZO_MESES_LABEL',
                DadosDaProspeccao::texto((string) $item->prazo_meses),
            ],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_DATA_APRESENTACAO_FORMAL_LABEL',
                DadosDaProspeccao::data($item->data_apresentacao_formal),
            ],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_JUSTIFICATIVA_ESTRATEGICA_LABEL',
                nl2br(DadosDaProspeccao::texto((string) $item->justificativa_estrategica)),
            ],
        ];
    }

    /**
     * O dinheiro como gravado: o símbolo da moeda e o valor no formato do idioma e, fora da moeda base, a cotação e a
     * data dela.
     *
     * @param   mixed  $partes  As partes do DinheiroField, como o modelo as lê.
     */
    private static function dinheiro(mixed $partes): string
    {
        if (!\is_array($partes)) {
            return DadosDaProspeccao::texto('');
        }

        try {
            $moeda = Fontes::dosCampos()?->moeda($partes['moeda']) ?? new Moeda($partes['moeda'], 2);
        } catch (\DomainException | \InvalidArgumentException) {
            return DadosDaProspeccao::texto($partes['moeda'] . ' ' . $partes['valor']);
        }

        $texto = DinheiroNaTela::formatar($partes['valor'], $moeda);

        if ($partes['cotacao'] !== '') {
            $texto = Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_DINHEIRO_COM_COTACAO',
                $texto,
                NumeroNoIdioma::paraTela($partes['cotacao'], 0),
                HTMLHelper::_('date', $partes['data_cotacao'], Text::_('DATE_FORMAT_LC4'), null)
            );
        }

        return DadosDaProspeccao::texto($texto);
    }
}
