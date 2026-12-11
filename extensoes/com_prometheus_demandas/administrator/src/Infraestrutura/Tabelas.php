<?php

namespace Prometheus\Component\Demandas\Administrator\Infraestrutura;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As tabelas do componente.
 */
final class Tabelas
{
    public const DEMANDAS       = '#__prometheus_demandas_demanda';
    public const VERSOES        = '#__prometheus_demandas_questionario_versao';
    public const PERGUNTAS      = '#__prometheus_demandas_pergunta';
    public const OPCOES         = '#__prometheus_demandas_opcao';
    public const RESPOSTAS      = '#__prometheus_demandas_resposta';
    public const RESPOSTA_ITENS = '#__prometheus_demandas_resposta_item';
    public const SEMEADOS       = '#__prometheus_demandas_semeado';
}
