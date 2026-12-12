<?php

namespace Prometheus\Component\Delegacao\Administrator\Infraestrutura;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As tabelas do componente.
 */
final class Tabelas
{
    public const DELEGACOES = '#__prometheus_delegacao_delegacao';
    public const RESPOSTAS  = '#__prometheus_delegacao_resposta';
    public const SEMEADOS   = '#__prometheus_delegacao_semeado';
}
