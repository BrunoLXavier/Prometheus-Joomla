<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As tabelas do componente.
 */
final class Tabelas
{
    public const CONTATOS = '#__prometheus_contatos_contato';
    public const LIGACOES = '#__prometheus_contatos_contato_empresa';
    public const SEMEADOS = '#__prometheus_contatos_semeado';
}
