<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente cujos registros se bloqueiam para edição pelo check-out nativo (RF-BAS-003 a 007). O
 * com_prometheus_auditoria lista os bloqueios ativos, os encerra com motivo e audita o desbloqueio do registro de outra
 * pessoa por estas tabelas, sem conhecer as classes do componente.
 */
interface RegistrosComBloqueio
{
    /**
     * @return  array<string, string>  Contexto (com_prometheus_<capacidade>.<entidade>) => tabela (#__...) com
     *                                 checked_out e checked_out_time.
     */
    public function tabelasComBloqueio(): array;
}
