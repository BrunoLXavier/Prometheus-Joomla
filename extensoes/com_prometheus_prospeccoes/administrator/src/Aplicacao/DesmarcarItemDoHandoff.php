<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\HandoffDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * Desmarca um item do checklist de handoff (RN-40): inativa a marca ativa, com o motivo na auditoria; a marca fica
 * guardada, e marcar de novo cria outra. Só na Aceita. A permissão o controlador confere; aqui, o bloqueio de quem
 * grava.
 */
final class DesmarcarItemDoHandoff
{
    public function __construct(
        private readonly HandoffDaProspeccao $handoff,
        private readonly PortasDaProspeccao $portas,
        private readonly Bloqueio $bloqueio,
        private readonly MarcarItemDoHandoff $marcar
    ) {
    }

    /**
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou fora da Aceita, ou item sem marca ativa.
     */
    public function executar(int $id, string $item, Motivo $motivo, int $usuarioId): void
    {
        $this->bloqueio->exigir($this->portas->trilha->contexto, $id, $usuarioId);

        $this->portas->trilha->transacao->executar(function () use ($id, $item, $motivo, $usuarioId): void {
            $this->marcar->naAceita($id);

            $marca = $this->handoff->marcas($id)[$item]
                ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::ITEM_NAO_MARCADO);

            $this->handoff->desmarcar($id, $item);
            $this->portas->trilha->auditoria->registrar(
                (new EventoDeAuditoria($this->portas->trilha->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                    ->comValores(
                        ['handoff_item' => $item, 'handoff_data' => $marca['data'],
                            'handoff_observacao' => $marca['observacao']],
                        ['handoff_item' => null, 'handoff_data' => null, 'handoff_observacao' => null]
                    )
                    ->comMotivo($motivo->texto)
            );
        });
    }
}
