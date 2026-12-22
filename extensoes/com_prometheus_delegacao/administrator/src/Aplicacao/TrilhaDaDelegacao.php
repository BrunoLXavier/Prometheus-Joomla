<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\Transacao;

/**
 * A gravação da delegação numa transação só, com a auditoria no contexto dela e, no que o Histórico da prospecção
 * mostra (a exceção da fila esgotada, decisão 4B), também no contexto da prospecção.
 */
final class TrilhaDaDelegacao
{
    public function __construct(
        public readonly Auditoria $auditoria,
        public readonly Transacao $transacao,
        public readonly string $contexto,
        public readonly string $contextoDaProspeccao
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

    /**
     * O evento na trilha da prospecção, para quem chama completar (valores, motivo) e registrar.
     */
    public function naProspeccao(int $prospeccaoId, string $acao, int $usuarioId): EventoDeAuditoria
    {
        return new EventoDeAuditoria($this->contextoDaProspeccao, $prospeccaoId, $acao, $usuarioId);
    }
}
