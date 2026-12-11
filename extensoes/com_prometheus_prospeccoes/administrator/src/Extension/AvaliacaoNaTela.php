<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Campo\NumeroNoIdioma;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\AvaliarTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ReguaDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RegistroDaApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Temperatura;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\ParametrosDaTemperaturaJoomla;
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
    /**
     * O texto de cada questão vem do domínio das questões, no rótulo do campo da resposta dela.
     */
    public static function rotularQuestoes(Form $form): void
    {
        foreach (Temperatura::QUESTOES as $questao) {
            if ($form->getField('temperatura_' . $questao) !== false) {
                $form->setFieldAttribute(
                    'temperatura_' . $questao,
                    'label',
                    Rotulos::valor(Temperatura::DOMINIO_DAS_QUESTOES, $questao)
                );
            }
        }
    }

    /**
     * @return  list<array{questao: string, resposta: string, pontos: string}>  Uma linha por questão, já traduzida;
     *          os pontos de cada resposta pelo parâmetro que vale agora (vazios se ele está fora do formato).
     */
    public static function respostas(\stdClass $item): array
    {
        $regua  = self::regua();
        $linhas = [];

        foreach (Temperatura::QUESTOES as $questao) {
            $codigo   = (string) ($item->{'temperatura_' . $questao} ?? '');
            $linhas[] = [
                'questao'  => Rotulos::valor(Temperatura::DOMINIO_DAS_QUESTOES, $questao),
                'resposta' => $codigo === '' ? Text::_('COM_PROMETHEUS_PROSPECCOES_SEM_RESPOSTA')
                    : Rotulos::valor(Temperatura::PREFIXO_DAS_RESPOSTAS . $questao, $codigo),
                'pontos'   => $codigo === '' || $regua === null ? '' : self::pontos($regua, $codigo),
            ];
        }

        return $linhas;
    }

    private static function regua(): ?ReguaDaTemperatura
    {
        $parametros = new ParametrosDaTemperaturaJoomla();

        try {
            return ReguaDaTemperatura::dosParametros([
                'minimoQuente'       => $parametros->minimoQuente(),
                'fatorDeTempo'       => $parametros->fatorDeTempo(),
                'pontosDasRespostas' => $parametros->pontosDasRespostas(),
            ]);
        } catch (ProspeccaoRecusada) {
            return null;
        }
    }

    private static function pontos(ReguaDaTemperatura $regua, string $codigo): string
    {
        try {
            return (string) $regua->pontos($codigo);
        } catch (ProspeccaoRecusada) {
            return '';
        }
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
