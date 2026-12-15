<?php

namespace Prometheus\Component\Delegacao\Administrator\Extension;

use Joomla\CMS\Language\Text;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A recusa da delegação na língua de quem vê.
 */
final class Mensagens
{
    private const CHAVES = [
        DelegacaoRecusada::INEXISTENTE        => 'COM_PROMETHEUS_DELEGACAO_ERRO_INEXISTENTE',
        DelegacaoRecusada::ENCERRADA          => 'COM_PROMETHEUS_DELEGACAO_ERRO_ENCERRADA',
        DelegacaoRecusada::SEM_AREA           => 'COM_PROMETHEUS_DELEGACAO_ERRO_SEM_AREA',
        DelegacaoRecusada::FORA_DA_FILA       => 'COM_PROMETHEUS_DELEGACAO_ERRO_FORA_DA_FILA',
        DelegacaoRecusada::SEM_LIMITE         => 'COM_PROMETHEUS_DELEGACAO_ERRO_SEM_LIMITE',
        DelegacaoRecusada::SEM_JUSTIFICATIVA  => 'COM_PROMETHEUS_DELEGACAO_ERRO_SEM_JUSTIFICATIVA',
        DelegacaoRecusada::SEM_MOTIVO         => 'COM_PROMETHEUS_DELEGACAO_ERRO_SEM_MOTIVO',
        DelegacaoRecusada::TEXTO_LONGO        => 'COM_PROMETHEUS_DELEGACAO_ERRO_TEXTO_LONGO',
        DelegacaoRecusada::PENDENTE_EXISTENTE => 'COM_PROMETHEUS_DELEGACAO_ERRO_PENDENTE_EXISTENTE',
        DelegacaoRecusada::NAO_PENDENTE       => 'COM_PROMETHEUS_DELEGACAO_ERRO_NAO_PENDENTE',
        DelegacaoRecusada::NAO_E_O_DESIGNADO  => 'COM_PROMETHEUS_DELEGACAO_ERRO_NAO_E_O_DESIGNADO',
        DelegacaoRecusada::NAO_PODE_CANCELAR  => 'COM_PROMETHEUS_DELEGACAO_ERRO_NAO_PODE_CANCELAR',
        DelegacaoRecusada::FILA_NAO_ESGOTADA  => 'COM_PROMETHEUS_DELEGACAO_ERRO_FILA_NAO_ESGOTADA',
        DelegacaoRecusada::DECISAO_INVALIDA   => 'COM_PROMETHEUS_DELEGACAO_ERRO_DECISAO_INVALIDA',
        DelegacaoRecusada::SUGESTAO_ENCERRADA => 'COM_PROMETHEUS_DELEGACAO_ERRO_SUGESTAO_ENCERRADA',
        DelegacaoRecusada::NAO_APTO           => 'COM_PROMETHEUS_DELEGACAO_ERRO_NAO_APTO',
        DelegacaoRecusada::JA_E_LIDER         => 'COM_PROMETHEUS_DELEGACAO_ERRO_JA_E_LIDER',
        DelegacaoRecusada::CARGA_CHEIA        => 'COM_PROMETHEUS_DELEGACAO_ERRO_CARGA_CHEIA',
        DelegacaoRecusada::CARGA_MUDOU        => 'COM_PROMETHEUS_DELEGACAO_ERRO_CARGA_MUDOU',
        DelegacaoRecusada::SIMULTANEA         => 'COM_PROMETHEUS_DELEGACAO_ERRO_SIMULTANEA',
    ];

    public static function de(DelegacaoRecusada $e): string
    {
        return Text::_(self::CHAVES[$e->codigo] ?? 'JERROR_AN_ERROR_HAS_OCCURRED');
    }
}
