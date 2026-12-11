<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\Transacao;

/**
 * A gravação da delegação numa transação só, com a auditoria no contexto dela.
 */
final class TrilhaDaDelegacao
{
    public function __construct(
        public readonly Auditoria $auditoria,
        public readonly Transacao $transacao,
        public readonly string $contexto
    ) {
    }

    /**
     * @param   array{0: array<string, mixed>, 1: array<string, mixed>}  $valores  Antes e depois.
     */
    public function auditar(int $id, string $acao, int $usuarioId, array $valores): void
    {
        $this->auditoria->registrar(
            (new EventoDeAuditoria($this->contexto, $id, $acao, $usuarioId))->comValores($valores[0], $valores[1])
        );
    }
}
