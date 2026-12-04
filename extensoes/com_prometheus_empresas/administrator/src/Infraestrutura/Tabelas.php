<?php

namespace Prometheus\Component\Empresas\Administrator\Infraestrutura;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As tabelas do componente.
 */
final class Tabelas
{
    public const EMPRESAS  = '#__prometheus_empresas_empresa';
    public const SIGLAS    = '#__prometheus_empresas_sigla_raiz';
    public const CONTRATOS = '#__prometheus_empresas_contrato_anterior';
    public const DIVISOES  = '#__prometheus_empresas_cnae_divisao';
    public const SEMEADOS  = '#__prometheus_empresas_semeado';

    /** A ordem do CNPJ da matriz (RF-ORG-002). */
    public const ORDEM_DA_MATRIZ = '0001';
}
