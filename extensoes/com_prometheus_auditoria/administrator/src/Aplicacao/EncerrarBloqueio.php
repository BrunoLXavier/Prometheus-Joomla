<?php

namespace Prometheus\Component\Auditoria\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\Porta\Desbloqueio;
use Prometheus\Component\Auditoria\Administrator\Dominio\BloqueioJaEncerrado;

/**
 * Encerra o bloqueio de edição de outra pessoa (RF-BAS-006): exige motivo, tira o check-out e grava na trilha quem
 * editava, desde quando e o motivo, tudo numa transação.
 */
final class EncerrarBloqueio
{
    public function __construct(
        private readonly Bloqueio $bloqueio,
        private readonly Desbloqueio $desbloqueio,
        private readonly Auditoria $auditoria,
        private readonly Transacao $transacao
    ) {
    }

    /**
     * @throws  \Prometheus\Biblioteca\Valor\MotivoVazio  Sem motivo.
     * @throws  BloqueioJaEncerrado                       O registro não está mais em edição.
     */
    public function executar(PedidoDeEncerramento $pedido): void
    {
        $motivo = new Motivo($pedido->motivo);
        $posse  = $this->bloqueio->de($pedido->contexto, $pedido->id) ?? throw new BloqueioJaEncerrado();
        $antes  = [
            'em_edicao_por' => $posse->usuarioId,
            'desde'         => $posse->desde?->format('Y-m-d H:i:s'),
            'ultimo_sinal'  => $posse->ultimoSinal?->format('Y-m-d H:i:s'),
        ];
        $evento = (new EventoDeAuditoria(
            $pedido->contexto,
            $pedido->id,
            AcaoAuditada::ENCERRAMENTO_DE_BLOQUEIO,
            $pedido->usuarioId
        ))->comValores($antes, ['em_edicao_por' => null, 'desde' => null, 'ultimo_sinal' => null])
            ->comMotivo($motivo->texto);

        $this->transacao->executar(function () use ($pedido, $posse, $evento): void {
            if (!$this->desbloqueio->liberar($pedido->contexto, $pedido->id, $posse->usuarioId)) {
                throw new BloqueioJaEncerrado();
            }

            $this->auditoria->registrar($evento);
        });
    }
}
