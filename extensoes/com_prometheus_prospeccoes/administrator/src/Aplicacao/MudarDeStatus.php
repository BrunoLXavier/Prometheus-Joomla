<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * Muda o status pela transição do quadro (RF-PRO-002 a 004, RN-71 a 73). A prospecção fica travada na transação:
 * se duas pessoas pedem ao mesmo tempo, a segunda espera, lê o status novo e é recusada; a conferência dos requisitos
 * (plg_workflow_prometheus) lê o registro gravado, não o da tela. As dispensas da etapa se encerram e a temperatura
 * se recalcula (RN-70) na mesma transação. A transição negada à pessoa no com_workflow é recusada antes (M19).
 */
final class MudarDeStatus
{
    public function __construct(
        private readonly PortasDaProspeccao $portas,
        private readonly Bloqueio $bloqueio,
        private readonly AvaliarTemperatura $temperatura
    ) {
    }

    /**
     * @throws  ProspeccaoRecusada  Transição negada à pessoa, que não sai do status atual, de exceção, recusada pelos
     *                              requisitos ou desfeita por uma gravação simultânea.
     */
    public function executar(int $id, int $transicaoId, int $usuarioId): void
    {
        if (!$this->portas->fluxo->podeExecutar($transicaoId, $usuarioId)) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::TRANSICAO_NEGADA);
        }

        $this->bloqueio->exigir($this->portas->trilha->contexto, $id, $usuarioId);

        $this->portas->trilha->transacao->executar(function () use ($id, $transicaoId, $usuarioId): void {
            $status    = $this->portas->prospeccoes->travar($id)
                ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);
            $transicao = $this->portas->fluxo->transicao($transicaoId);

            if ($transicao === null || $transicao->excecao || $transicao->de !== $status) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::TRANSICAO_INVALIDA);
            }

            if (!$this->portas->fluxo->executar($id, $transicaoId)) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::TRANSICAO_RECUSADA);
            }

            $this->portas->vizinhos->dispensas->encerrar($id);
            $this->temperatura->naMudancaDeStatus($id, $transicao->para, $usuarioId, false);
        });
    }
}
