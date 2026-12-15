<?php

namespace Prometheus\Component\Demandas\Administrator\Extension;

use Joomla\CMS\Language\Text;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A recusa das demandas na língua de quem vê. A mensagem de um campo começa pelo rótulo dele, para a lista de erros
 * da tela pôr o "→ Ir"; a de uma pergunta diz o número dela.
 */
final class Mensagens
{
    private const CHAVES = [
        DemandaRecusada::SEM_EMPRESA            => 'COM_PROMETHEUS_DEMANDAS_ERRO_SEM_EMPRESA',
        DemandaRecusada::SEM_PORTA              => 'COM_PROMETHEUS_DEMANDAS_ERRO_SEM_PORTA',
        DemandaRecusada::SEM_ANTERIOR           => 'COM_PROMETHEUS_DEMANDAS_ERRO_SEM_ANTERIOR',
        DemandaRecusada::ANTERIOR_INVALIDA      => 'COM_PROMETHEUS_DEMANDAS_ERRO_ANTERIOR_INVALIDA',
        DemandaRecusada::CONTATO_FUTURO         => 'COM_PROMETHEUS_DEMANDAS_ERRO_CONTATO_FUTURO',
        DemandaRecusada::SEM_COLABORADOR        => 'COM_PROMETHEUS_DEMANDAS_ERRO_SEM_COLABORADOR',
        DemandaRecusada::LIDER_INDEVIDO         => 'COM_PROMETHEUS_DEMANDAS_ERRO_LIDER_INDEVIDO',
        DemandaRecusada::LIDER_INVALIDO         => 'COM_PROMETHEUS_DEMANDAS_ERRO_LIDER_INVALIDO',
        DemandaRecusada::SEM_VERSAO_EM_USO      => 'COM_PROMETHEUS_DEMANDAS_ERRO_SEM_VERSAO_EM_USO',
        DemandaRecusada::VERSAO_MUDOU           => 'COM_PROMETHEUS_DEMANDAS_ERRO_VERSAO_MUDOU',
        DemandaRecusada::FALTA_RESPOSTA         => 'COM_PROMETHEUS_DEMANDAS_ERRO_FALTA_RESPOSTA',
        DemandaRecusada::OPCAO_INEXISTENTE      => 'COM_PROMETHEUS_DEMANDAS_ERRO_OPCAO_INEXISTENTE',
        DemandaRecusada::FORA_DA_TRIAGEM        => 'COM_PROMETHEUS_DEMANDAS_ERRO_FORA_DA_TRIAGEM',
        DemandaRecusada::NAO_E_RASCUNHO         => 'COM_PROMETHEUS_DEMANDAS_ERRO_NAO_E_RASCUNHO',
        DemandaRecusada::JA_HA_RASCUNHO         => 'COM_PROMETHEUS_DEMANDAS_ERRO_JA_HA_RASCUNHO',
        DemandaRecusada::SEM_PERGUNTAS          => 'COM_PROMETHEUS_DEMANDAS_ERRO_SEM_PERGUNTAS',
        DemandaRecusada::ENUNCIADO_VAZIO        => 'COM_PROMETHEUS_DEMANDAS_ERRO_ENUNCIADO_VAZIO',
        DemandaRecusada::OPCAO_VAZIA            => 'COM_PROMETHEUS_DEMANDAS_ERRO_OPCAO_VAZIA',
        DemandaRecusada::POUCAS_OPCOES          => 'COM_PROMETHEUS_DEMANDAS_ERRO_POUCAS_OPCOES',
        DemandaRecusada::PONTOS_INVALIDOS       => 'COM_PROMETHEUS_DEMANDAS_ERRO_PONTOS_INVALIDOS',
        DemandaRecusada::TEXTO_LONGO            => 'COM_PROMETHEUS_DEMANDAS_ERRO_TEXTO_LONGO',
        DemandaRecusada::RESULTADO_DESCONHECIDO => 'COM_PROMETHEUS_DEMANDAS_ERRO_RESULTADO_DESCONHECIDO',
        DemandaRecusada::PAPEL_REPETIDO         => 'COM_PROMETHEUS_DEMANDAS_ERRO_PAPEL_REPETIDO',
        DemandaRecusada::PAPEL_DESCONHECIDO     => 'COM_PROMETHEUS_DEMANDAS_ERRO_PAPEL_DESCONHECIDO',
        DemandaRecusada::INEXISTENTE            => 'COM_PROMETHEUS_DEMANDAS_ERRO_INEXISTENTE',
    ];

    public static function de(DemandaRecusada $e): string
    {
        $texto = Text::_(self::CHAVES[$e->codigo] ?? 'JERROR_AN_ERROR_HAS_OCCURRED');

        return $e->posicao > 0
            ? Text::sprintf('COM_PROMETHEUS_DEMANDAS_ERRO_NA_PERGUNTA', $e->posicao, $texto)
            : $texto;
    }
}
