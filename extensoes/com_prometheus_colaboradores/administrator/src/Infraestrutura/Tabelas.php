<?php

namespace Prometheus\Component\Colaboradores\Administrator\Infraestrutura;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As tabelas do componente.
 */
final class Tabelas
{
    public const COLABORADORES = '#__prometheus_colaboradores_colaborador';
    public const AREAS         = '#__prometheus_colaboradores_colaborador_area';
    public const COMPETENCIAS  = '#__prometheus_colaboradores_colaborador_competencia';
    public const SETORES       = '#__prometheus_colaboradores_colaborador_setor';
    public const FILAS         = '#__prometheus_colaboradores_fila';
    public const POSICOES      = '#__prometheus_colaboradores_fila_posicao';
    public const SEMEADOS      = '#__prometheus_colaboradores_semeado';
}
