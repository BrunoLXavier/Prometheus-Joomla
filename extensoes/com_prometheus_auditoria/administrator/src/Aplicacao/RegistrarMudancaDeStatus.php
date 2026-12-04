<?php

namespace Prometheus\Component\Auditoria\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Auditoria\MudancaDeStatus;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\Porta\HistoricoDeStatus;

/**
 * Grava uma transição feita no histórico de status (RN-73) e, como mudança de status, na trilha de auditoria (RD-05),
 * as duas numa transação.
 */
final class RegistrarMudancaDeStatus
{
    public function __construct(
        private readonly HistoricoDeStatus $historico,
        private readonly Auditoria $auditoria,
        private readonly Transacao $transacao
    ) {
    }

    public function executar(MudancaDeStatus $mudanca): void
    {
        $evento = (new EventoDeAuditoria(
            $mudanca->contexto,
            $mudanca->registroId,
            AcaoAuditada::MUDANCA_DE_STATUS,
            $mudanca->usuarioId
        ))->comValores(
            ['estagio_id' => $mudanca->deEstagio()],
            ['estagio_id' => $mudanca->paraEstagio(), 'transicao_id' => $mudanca->transicaoId]
        );

        $this->transacao->executar(function () use ($mudanca, $evento): void {
            $this->historico->registrar($mudanca);
            $this->auditoria->registrar($evento);
        });
    }
}
