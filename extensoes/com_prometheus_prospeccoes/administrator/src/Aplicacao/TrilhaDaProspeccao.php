<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Biblioteca\Relogio\Relogio;

/**
 * A trilha dos casos de uso da prospecção: a auditoria, a transação que junta a gravação e a auditoria, o relógio e
 * o contexto em que a trilha grava a prospecção.
 */
final class TrilhaDaProspeccao
{
    public function __construct(
        public readonly Auditoria $auditoria,
        public readonly Transacao $transacao,
        public readonly Relogio $relogio,
        public readonly string $contexto
    ) {
        if ($contexto === '') {
            throw new \InvalidArgumentException('contexto');
        }
    }
}
