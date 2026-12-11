<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao;

/**
 * Os contextos da auditoria e do bloqueio de edição das demandas (com_<componente>.<entidade>).
 */
final class Contextos
{
    public const DEMANDA  = 'com_prometheus_demandas.demanda';
    public const VERSAO   = 'com_prometheus_demandas.versao';
    public const RESPOSTA = 'com_prometheus_demandas.resposta';
}
