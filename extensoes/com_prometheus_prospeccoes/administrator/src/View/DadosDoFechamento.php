<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Tela\SimNao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As seções Proposta (etapa 5) e Encerramento (o aceite, etapa 6, ou a causa da saída sem conversão) dos dados da
 * prospecção, só para leitura (DadosDaProspeccao): a propriedade intelectual com a cláusula, os parceiros de PD&I com
 * o repasse na moeda em que foi digitado, o link dos sistemas corporativos, o valor final, a evidência do aceite (a
 * referência, nunca o documento), a causa principal e, na Aceita, o contrato e as receitas por ano.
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

        $causa = (string) ($item->causa_nao_conversao ?? '');
        $linhas = $causa === '' ? [] : [['COM_PROMETHEUS_PROSPECCOES_CAMPO_CAUSA_LABEL', self::causa($causa)]];

        return [
            ...$linhas,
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
            ...self::contrato($item),
        ];
    }

    /**
     * O contrato da Aceita (decisão 5C): o número e a data de assinatura, e a receita prevista de cada ano, na moeda
     * em que foi digitada.
     *
     * @return  list<array{0: string, 1: string}>
     */
    private static function contrato(\stdClass $item): array
    {
        $numero   = trim((string) ($item->numero_contrato ?? ''));
        $data     = (string) ($item->data_assinatura ?? '');
        $receitas = array_map(
            fn (array $r) => DadosDaProspeccao::texto((string) $r['ano']) . ': '
                . DadosDaSolucaoTecnica::dinheiro($r['valor']),
            array_values((array) ($item->receitas ?? []))
        );

        return [
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_CONTRATO_LABEL', $numero === '' && $data === ''
                ? DadosDaProspeccao::texto('') : DadosDaProspeccao::texto(Text::sprintf(
                    'COM_PROMETHEUS_PROSPECCOES_FEITO_CONTRATO',
                    $numero,
                    $data === '' ? '' : HTMLHelper::_('date', $data, Text::_('DATE_FORMAT_LC4'), null)
                ))],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_RECEITAS_LABEL',
                $receitas === [] ? DadosDaProspeccao::texto('') : implode('<br>', $receitas),
            ],
        ];
    }

    /**
     * O encerramento sem conversão (RN-21): o status, a causa, a data da decisão, as lições e quem mudou o status.
     *
     * @param   string|null  $quando  A mudança para o status final, em UTC; null sem o histórico.
     *
     * @return  list<array{0: string, 1: string}>
     */
    public static function semConversao(\stdClass $item, string $status, int $usuario, ?string $quando): array
    {
        $registro = $quando === null ? DadosDaProspeccao::texto('') : DadosDaProspeccao::texto(Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_REGISTRADO_EM',
            Rotulos::usuario($usuario),
            HTMLHelper::_('date', $quando, Text::_('DATE_FORMAT_LC4') . ' H:i')
        ));

        return [
            ['COM_PROMETHEUS_PROSPECCOES_COLUNA_STATUS', DadosDaProspeccao::texto(Rotulos::status($status))],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_CAUSA_LABEL',
                self::causa((string) ($item->causa_nao_conversao ?? '')),
            ],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_DATA_DECISAO_LABEL', DadosDaProspeccao::data($item->data_decisao ?? '')],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_LICOES_LABEL',
                nl2br(DadosDaProspeccao::texto((string) ($item->licoes_aprendidas ?? ''))),
            ],
            ['COM_PROMETHEUS_PROSPECCOES_REGISTRADO_POR', $registro],
        ];
    }

    /**
     * Sem a causa, a prospecção foi encerrada antes de a causa existir (pacote 1.3.0).
     */
    private static function causa(string $causa): string
    {
        return $causa === '' ? DadosDaProspeccao::texto(Text::_('COM_PROMETHEUS_PROSPECCOES_CAUSA_NAO_REGISTRADA'))
            : DadosDaProspeccao::dominio('motivo_nao_conversao', $causa);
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
            return DadosDaProspeccao::texto(SimNao::texto(false));
        }

        $clausula = trim((string) ($item->clausula_pi ?? ''));

        return DadosDaProspeccao::texto(SimNao::texto(true))
            . ($clausula === '' ? '' : '<br>' . nl2br(DadosDaProspeccao::texto($clausula)));
    }
}
