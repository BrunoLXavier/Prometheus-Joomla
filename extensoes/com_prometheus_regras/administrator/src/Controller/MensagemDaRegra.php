<?php

namespace Prometheus\Component\Regras\Administrator\Controller;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Joomla\Mvc\MensagemDaRecusa;
use Prometheus\Biblioteca\Parametro\VigenciaRecusada;
use Prometheus\Component\Regras\Administrator\Aplicacao\CadastroIndisponivel;
use Prometheus\Component\Regras\Administrator\Aplicacao\CancelamentoAnual;
use Prometheus\Component\Regras\Administrator\Dominio\CancelamentoRecusado;
use Prometheus\Component\Regras\Administrator\Dominio\DispensaRecusada;
use Prometheus\Component\Regras\Administrator\Dominio\MoedaRecusada;
use Prometheus\Component\Regras\Administrator\Dominio\RenovacaoAnual;
use Prometheus\Component\Regras\Administrator\Dominio\TrocaDaMoedaBaseRecusada;
use Prometheus\Component\Regras\Administrator\Dominio\ValorRecusado;
use Prometheus\Component\Regras\Administrator\Model\ParametroModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Traduz a recusa dos casos de uso das vigências e das dispensas para a mensagem da tela; as comuns (bloqueio, motivo,
 * registro) são da biblioteca (MensagemDaRecusa), que já devolve HTML escapado. Também a mensagem do cancelamento.
 */
final class MensagemDaRegra
{
    private const VIGENCIA = [
        VigenciaRecusada::MOTIVO_VAZIO        => 'COM_PROMETHEUS_REGRAS_ERRO_MOTIVO_VAZIO',
        VigenciaRecusada::FIM_ANTES_DO_INICIO => 'COM_PROMETHEUS_REGRAS_ERRO_SOBREPOSICAO',
        VigenciaRecusada::INICIO_NO_PASSADO   => 'COM_PROMETHEUS_REGRAS_ERRO_INICIO_NO_PASSADO',
        VigenciaRecusada::SOBREPOSICAO        => 'COM_PROMETHEUS_REGRAS_ERRO_SOBREPOSICAO',
        VigenciaRecusada::AGENDADA_COM_FIM    => 'COM_PROMETHEUS_REGRAS_ERRO_SOBREPOSICAO',
        VigenciaRecusada::SEM_VIGENCIA        => 'COM_PROMETHEUS_REGRAS_ERRO_SEM_VIGENCIA',
    ];

    private const CANCELAMENTO = [
        CancelamentoRecusado::INEXISTENTE => 'COM_PROMETHEUS_REGRAS_ERRO_VIGENCIA_INEXISTENTE',
        CancelamentoRecusado::JA_COMECOU  => 'COM_PROMETHEUS_REGRAS_ERRO_VIGENCIA_JA_COMECOU',
    ];

    private const TROCA_DA_MOEDA_BASE = [
        TrocaDaMoedaBaseRecusada::AGENDADA    => 'COM_PROMETHEUS_REGRAS_ERRO_MOEDA_BASE_AGENDADA',
        TrocaDaMoedaBaseRecusada::COM_VALORES => 'COM_PROMETHEUS_REGRAS_ERRO_MOEDA_BASE_COM_VALORES',
    ];

    private const MOEDA = [
        MoedaRecusada::FORMATO          => 'COM_PROMETHEUS_REGRAS_ERRO_MOEDA_FORMATO',
        MoedaRecusada::FORA_DO_CADASTRO => 'COM_PROMETHEUS_REGRAS_ERRO_MOEDA_FORA_DO_CADASTRO',
        MoedaRecusada::SEM_MOEDA        => 'COM_PROMETHEUS_REGRAS_ERRO_MOEDA_AUSENTE',
        MoedaRecusada::CASAS            => 'COM_PROMETHEUS_REGRAS_ERRO_MOEDA_CASAS',
    ];

    private const DISPENSA = [
        DispensaRecusada::NAO_DISPENSAVEL  => 'COM_PROMETHEUS_REGRAS_ERRO_DISPENSA_NAO_DISPENSAVEL',
        DispensaRecusada::FORA_DO_GRUPO    => 'COM_PROMETHEUS_REGRAS_ERRO_DISPENSA_FORA_DO_GRUPO',
        DispensaRecusada::JA_DISPENSADO    => 'COM_PROMETHEUS_REGRAS_ERRO_DISPENSA_JA_DISPENSADO',
        DispensaRecusada::INEXISTENTE      => 'COM_PROMETHEUS_REGRAS_ERRO_DISPENSA_INEXISTENTE',
        DispensaRecusada::JA_ENCERRADA     => 'COM_PROMETHEUS_REGRAS_ERRO_DISPENSA_JA_ENCERRADA',
        DispensaRecusada::SO_QUEM_CONCEDEU => 'COM_PROMETHEUS_REGRAS_ERRO_DISPENSA_SO_QUEM_CONCEDEU',
    ];

    /**
     * @throws  \DomainException  Recusa que nenhum dos dois conhece: segue para quem chamou.
     */
    public static function de(\DomainException $e): string
    {
        Idioma::carregar();

        return match (true) {
            $e instanceof VigenciaRecusada         => Text::_(self::VIGENCIA[$e->codigo]),
            $e instanceof CancelamentoRecusado     => Text::_(self::CANCELAMENTO[$e->codigo]),
            $e instanceof DispensaRecusada         => Text::_(self::DISPENSA[$e->codigo]),
            $e instanceof TrocaDaMoedaBaseRecusada => Text::_(self::TROCA_DA_MOEDA_BASE[$e->codigo]),
            $e instanceof MoedaRecusada            => Text::_(self::MOEDA[$e->codigo]),
            $e instanceof CadastroIndisponivel     => Text::_('COM_PROMETHEUS_REGRAS_ERRO_CADASTRO_INDISPONIVEL'),
            $e instanceof ValorRecusado            => Text::_(ParametroModel::TIPOS[$e->tipo->value][1]),
            default                                => MensagemDaRecusa::de($e),
        };
    }

    /**
     * A mensagem do cancelamento; no parâmetro anual, até quando a anterior vale e que a cópia vem em 01/01 (decisão
     * 2B). As datas são as de Brasília, onde o ano civil do parâmetro se conta (RenovacaoAnual).
     */
    public static function doCancelamento(?CancelamentoAnual $anual): string
    {
        Idioma::carregar();

        if ($anual === null) {
            return Text::_('COM_PROMETHEUS_REGRAS_VIGENCIA_CANCELADA');
        }

        $fim    = $anual->anterior->fim ?? $anual->inicioDaCancelada;
        $ultimo = $fim->modify('-1 second');
        $data   = fn (\DateTimeImmutable $dia): string => HTMLHelper::_(
            'date',
            $dia->format('Y-m-d H:i:s'),
            Text::_('DATE_FORMAT_LC4'),
            RenovacaoAnual::FUSO
        );

        return Text::sprintf(
            'COM_PROMETHEUS_REGRAS_VIGENCIA_CANCELADA_ANUAL',
            $data($anual->inicioDaCancelada),
            RenovacaoAnual::anoDe($ultimo),
            $data($ultimo),
            $data($fim)
        );
    }
}
