<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Biblioteca\Relogio\Relogio;

/**
 * Auditoria, transação, relógio e bloqueio de edição, comuns aos casos de uso.
 */
final class TrilhaDaDemanda
{
    public function __construct(
        public readonly Auditoria $auditoria,
        public readonly Transacao $transacao,
        public readonly Relogio $relogio,
        public readonly Bloqueio $bloqueio
    ) {
    }
}
