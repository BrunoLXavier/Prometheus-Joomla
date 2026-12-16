<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View;

use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As seções Proposta (etapa 5) e Encerramento (o aceite, etapa 6) dos dados da prospecção, só para leitura
 * (DadosDaProspeccao): a propriedade intelectual com a cláusula, os parceiros de PD&I com o repasse na moeda em que foi
 * digitado, o link dos sistemas corporativos, o valor final e a evidência do aceite (a referência, nunca o documento).
 */
final class DadosDoFechamento
{
    /**
     * @return  list<array{0: string, 1: string}>
     */
    public static function proposta(\stdClass $item): array
    {
        $parceiros = [];

        foreach ((array) ($item->parceiros ?? []) as $linha) {
            $repasse     = $linha['repasse'] ?? '';
            $parceiros[] = DadosDaProspeccao::referenciaDaEmpresa((int) ($linha['empresa_id'] ?? 0)) . ' · '
                . DadosDaProspeccao::dominio('tipo_parceiro_pdi', $linha['tipo'] ?? '')
                . (\is_array($repasse) ? ' · ' . DadosDaSolucaoTecnica::dinheiro($repasse) : '');
        }

        return [
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_BOLSISTAS_LABEL',
                DadosDaProspeccao::texto((string) ($item->bolsistas_previstos ?? '')),
            ],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_POTENCIAL_PI_LABEL', self::propriedadeIntelectual($item)],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_PARCEIROS_LABEL',
                $parceiros === [] ? DadosDaProspeccao::texto('') : implode('<br>', $parceiros),
            ],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_LINK_SISTEMAS_LABEL',
                DadosDaProspeccao::externo((string) ($item->link_sistemas_corporativos ?? '')),
            ],
        ];
    }

    /**
     * @return  list<array{0: string, 1: string}>
     */
    public static function encerramento(\stdClass $item): array
    {
        $tipo       = (string) ($item->tipo_evidencia_aceite ?? '');
        $referencia = trim((string) ($item->evidencia_aceite ?? ''));
        $evidencia  = $tipo === '' && $referencia === '' ? DadosDaProspeccao::texto('')
            : DadosDaProspeccao::dominio('tipo_evidencia_aceite', $tipo) . ' · '
                . DadosDaProspeccao::texto($referencia);

        return [
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_VALOR_FINAL_LABEL',
                DadosDaSolucaoTecnica::dinheiro($item->valor_final ?? ''),
            ],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_EVIDENCIA_LABEL', $evidencia],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_DATA_DECISAO_LABEL', DadosDaProspeccao::data($item->data_decisao ?? '')],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_LICOES_LABEL',
                nl2br(DadosDaProspeccao::texto((string) ($item->licoes_aprendidas ?? ''))),
            ],
        ];
    }

    /**
     * "Sim", com a cláusula acordada abaixo, ou "Não"; sem resposta, o traço.
     */
    private static function propriedadeIntelectual(\stdClass $item): string
    {
        $potencial = $item->potencial_pi ?? null;

        if ($potencial === null || $potencial === '') {
            return DadosDaProspeccao::texto('');
        }

        if (!(int) $potencial) {
            return DadosDaProspeccao::texto(Text::_('JNO'));
        }

        $clausula = trim((string) ($item->clausula_pi ?? ''));

        return DadosDaProspeccao::texto(Text::_('JYES'))
            . ($clausula === '' ? '' : '<br>' . nl2br(DadosDaProspeccao::texto($clausula)));
    }
}
