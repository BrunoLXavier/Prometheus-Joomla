<?php

namespace Prometheus\Component\Auditoria\Administrator\Extension;

use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Serviço público da auditoria, que o plg_content_prometheusauditoria alcança por bootComponent().
 */
interface AuditoriaService
{
    /**
     * Grava uma gravação vista de fora, com o registro inteiro antes e depois: só os campos que mudaram entram na
     * trilha, e nada entra se nada mudou (RD-12).
     */
    public function registrarMudanca(EventoDeAuditoria $completo): void;

    /**
     * @param   string  $tabela  Tabela com check-out (#__...).
     *
     * @return  string|null  O contexto dos registros dela, se é de um componente do Prometheus ligado.
     */
    public function contextoDaTabela(string $tabela): ?string;

    /**
     * @return  array<string, string>  Contexto => tabela com check-out, de todos os componentes do Prometheus ligados.
     */
    public function tabelasBloqueaveis(): array;
}
