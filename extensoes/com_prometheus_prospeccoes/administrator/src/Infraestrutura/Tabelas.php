<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As tabelas do componente.
 */
final class Tabelas
{
    public const PROSPECCOES = '#__prometheus_prospeccoes_prospeccao';
    public const SEQUENCIAS  = '#__prometheus_prospeccoes_prospeccao_sequencia';
    public const PESSOAS     = '#__prometheus_prospeccoes_prospeccao_pessoa';
    public const EMPRESAS    = '#__prometheus_prospeccoes_prospeccao_empresa';
    public const FONTES      = '#__prometheus_prospeccoes_prospeccao_fonte_receita';
    public const PARCEIROS   = '#__prometheus_prospeccoes_prospeccao_parceiro';
    public const RECEITAS    = '#__prometheus_prospeccoes_prospeccao_receita_ano';
    public const HANDOFF     = '#__prometheus_prospeccoes_handoff_item';
    public const SEMEADOS    = '#__prometheus_prospeccoes_semeado';
    public const ESTAGIOS    = '#__prometheus_prospeccoes_estagio';
    public const AVISOS      = '#__prometheus_prospeccoes_ticket_aviso';
}
