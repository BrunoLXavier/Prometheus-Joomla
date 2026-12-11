<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Campo\NumeroNoIdioma;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\AvaliarTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RegistroDaApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Temperatura;
use Prometheus\Component\Prospeccoes\Administrator\View\Rotulos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A avaliação de temperatura e o registro da apresentação como a tela os mostra: as respostas, a conta, quando e em
 * que momento a temperatura foi calculada, e a marca de atraso das percepções. Lê a prospecção como o
 * ProspeccaoModel a devolve.
 */
final class AvaliacaoNaTela
{
    /** Questão => o rótulo dela e o texto de cada resposta, pelos pontos (0, 1 e 2). */
    private const QUESTOES = [
        'q1' => ['COM_PROMETHEUS_PROSPECCOES_CAMPO_Q1_LABEL', ['COM_PROMETHEUS_PROSPECCOES_Q1_0',
            'COM_PROMETHEUS_PROSPECCOES_Q1_1', 'COM_PROMETHEUS_PROSPECCOES_Q1_2']],
        'q2' => ['COM_PROMETHEUS_PROSPECCOES_CAMPO_Q2_LABEL', ['COM_PROMETHEUS_PROSPECCOES_Q2_0',
            'COM_PROMETHEUS_PROSPECCOES_Q2_1', 'COM_PROMETHEUS_PROSPECCOES_Q2_2']],
        'q3' => ['COM_PROMETHEUS_PROSPECCOES_CAMPO_Q3_LABEL', ['COM_PROMETHEUS_PROSPECCOES_Q3_0',
            'COM_PROMETHEUS_PROSPECCOES_Q3_1', 'COM_PROMETHEUS_PROSPECCOES_Q3_2']],
        'q4' => ['COM_PROMETHEUS_PROSPECCOES_CAMPO_Q4_LABEL', ['COM_PROMETHEUS_PROSPECCOES_Q4_0',
            'COM_PROMETHEUS_PROSPECCOES_Q4_1', 'COM_PROMETHEUS_PROSPECCOES_Q4_2']],
        'q5' => ['COM_PROMETHEUS_PROSPECCOES_CAMPO_Q5_LABEL', ['COM_PROMETHEUS_PROSPECCOES_Q5_0',
            'COM_PROMETHEUS_PROSPECCOES_Q5_1', 'COM_PROMETHEUS_PROSPECCOES_Q5_2']],
        'q6' => ['COM_PROMETHEUS_PROSPECCOES_CAMPO_Q6_LABEL', ['COM_PROMETHEUS_PROSPECCOES_Q6_0',
            'COM_PROMETHEUS_PROSPECCOES_Q6_1', 'COM_PROMETHEUS_PROSPECCOES_Q6_2']],
    ];

    /**
     * @return  list<array{questao: string, resposta: string, pontos: string}>  Uma linha por questão, já traduzida.
     */
    public static function respostas(\stdClass $item): array
    {
        $linhas = [];

        foreach (Temperatura::QUESTOES as $questao) {
            [$rotulo, $respostas] = self::QUESTOES[$questao];
            $valor                = $item->{'temperatura_' . $questao} ?? null;
            $linhas[]             = [
                'questao'  => Text::_($rotulo),
                'resposta' => Text::_($valor === null ? 'COM_PROMETHEUS_PROSPECCOES_SEM_RESPOSTA'
                    : $respostas[(int) $valor] ?? 'COM_PROMETHEUS_PROSPECCOES_SEM_RESPOSTA'),
                'pontos'   => $valor === null ? '' : (string) (int) $valor,
            ];
        }

        return $linhas;
    }

    public static function quente(string $temperatura): bool
    {
        return $temperatura === Temperatura::QUENTE;
    }

    /**
     * @return  string  "10 × fator 1,0 = 10,0 (Quente com 7)", ou vazio sem a avaliação completa.
     */
    public static function conta(\stdClass $item): string
    {
        if (($item->temperatura_pontos ?? null) === null) {
            return '';
        }

        return Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_TEMPERATURA_CONTA',
            (int) $item->temperatura_soma,
            NumeroNoIdioma::paraTela((string) $item->temperatura_fator, 1),
            NumeroNoIdioma::paraTela((string) $item->temperatura_pontos, 1),
            NumeroNoIdioma::paraTela((string) $item->temperatura_corte, 0)
        );
    }

    /**
     * @return  string  "28/11/2026, na mudança para Apresentação", ou vazio se nunca foi calculada.
     */
    public static function quando(\stdClass $item): string
    {
        $em = $item->temperatura_avaliada_em ?? null;

        if ($em === null) {
            return '';
        }

        $momento = (string) $item->temperatura_momento;
        $data    = HTMLHelper::_('date', (string) $em, Text::_('DATE_FORMAT_LC4'));

        return match (true) {
            $momento === AvaliarTemperatura::RESPOSTAS => Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_TEMPERATURA_AO_RESPONDER',
                $data
            ),
            $momento === AvaliarTemperatura::REGISTRO  => Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_TEMPERATURA_AO_REGISTRAR',
                $data
            ),
            \in_array($momento, Etapas::STATUS, true)  => Text::sprintf(
                'COM_PROMETHEUS_PROSPECCOES_TEMPERATURA_NA_MUDANCA',
                $data,
                Rotulos::status($momento)
            ),
            default                                     => $data,
        };
    }

    public static function apresentacao(\stdClass $item): RegistroDaApresentacao
    {
        $em = $item->percepcoes_registradas_em ?? null;

        return new RegistroDaApresentacao([
            'formato'      => (string) ($item->formato_apresentacao ?? ''),
            'data'         => (string) ($item->data_apresentacao ?? ''),
            'percepcoes'   => (string) ($item->percepcoes_oportunidades ?? ''),
            'percepcoesEm' => $em === null ? null : new \DateTimeImmutable((string) $em, new \DateTimeZone('UTC')),
            'outrasDatas'  => [],
        ]);
    }

    /**
     * @return  string  "Gravadas em 02/12/2026 às 09:10", com a marca de atraso; vazio se nunca foram gravadas.
     */
    public static function percepcoesGravadas(\stdClass $item): string
    {
        $em = $item->percepcoes_registradas_em ?? null;

        if ($em === null) {
            return '';
        }

        $texto = htmlspecialchars(Text::sprintf(
            'COM_PROMETHEUS_PROSPECCOES_PERCEPCOES_GRAVADAS',
            HTMLHelper::_('date', (string) $em, Text::_('DATE_FORMAT_LC4')),
            HTMLHelper::_('date', (string) $em, 'H:i')
        ), ENT_QUOTES, 'UTF-8');

        return $texto . (self::apresentacao($item)->atrasado()
            ? ' <span class="badge bg-warning text-dark">' . Text::_('COM_PROMETHEUS_PROSPECCOES_COM_ATRASO')
                . '</span>'
            : '');
    }
}
