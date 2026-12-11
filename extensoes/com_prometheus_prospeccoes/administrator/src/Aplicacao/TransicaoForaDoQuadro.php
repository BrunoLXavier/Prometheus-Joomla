<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * Transição fora do quadro (RF-PRO-012): leva a prospecção a outro status sem a regra da etapa, só por quem a
 * Coordenação autoriza (o controlador confere a ação prometheus.transicao_excecao), com motivo, e fica no histórico
 * como exceção, com a temperatura recalculada (RN-70). Prospecção encerrada não volta por aqui.
 */
final class TransicaoForaDoQuadro
{
    public function __construct(
        private readonly PortasDaProspeccao $portas,
        private readonly Bloqueio $bloqueio,
        private readonly AvaliarTemperatura $temperatura
    ) {
    }

    /**
     * @throws  ProspeccaoRecusada  Prospecção encerrada, status igual ao atual ou sem transição de exceção.
     */
    public function executar(int $id, string $para, Motivo $motivo, int $usuarioId): void
    {
        $this->bloqueio->exigir($this->portas->trilha->contexto, $id, $usuarioId);

        $this->portas->trilha->transacao->executar(function () use ($id, $para, $motivo, $usuarioId): void {
            $status = $this->portas->prospeccoes->travar($id)
                ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);

            if (Etapas::final($status)) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::JA_ENCERRADA);
            }

            $transicao = $para === $status ? null : $this->portas->fluxo->excecaoPara($para);

            if ($transicao === null) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::TRANSICAO_INVALIDA);
            }

            if (!$this->portas->fluxo->executar($id, $transicao)) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::TRANSICAO_RECUSADA);
            }

            $this->portas->vizinhos->dispensas->encerrar($id);
            $this->temperatura->naMudancaDeStatus($id, $para, $usuarioId, true);
            $this->portas->trilha->auditoria->registrar(
                (new EventoDeAuditoria(
                    $this->portas->trilha->contexto,
                    $id,
                    AcaoAuditada::EXCECAO_DE_STATUS,
                    $usuarioId
                ))
                    ->comValores(['status' => $status], ['status' => $para])
                    ->comMotivo($motivo->texto)
            );
        });
    }
}
