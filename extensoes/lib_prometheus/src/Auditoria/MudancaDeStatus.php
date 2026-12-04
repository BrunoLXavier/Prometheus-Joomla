<?php

namespace Prometheus\Biblioteca\Auditoria;

/**
 * Uma transição do fluxo de trabalho feita num registro, para o histórico de status (RN-73): quem fez, de que estágio
 * para qual e por qual transição. A hora é de quem grava (o adaptador, pelo relógio em UTC).
 */
final class MudancaDeStatus
{
    private ?int $deEstagio = null;

    private ?int $paraEstagio = null;

    /**
     * Os estágios entram por entre(): o construtor fica no limite de quatro parâmetros (AGENTS.md, seção 7).
     *
     * @param   string  $contexto     com_prometheus_<capacidade>.<entidade>.
     * @param   int     $registroId   Registro que mudou de estágio.
     * @param   int     $transicaoId  Transição executada (#__workflow_transitions.id).
     * @param   int     $usuarioId    Quem a executou; 0 é o sistema.
     */
    public function __construct(
        public readonly string $contexto,
        public readonly int $registroId,
        public readonly int $transicaoId,
        public readonly int $usuarioId
    ) {
        if ($contexto === '' || $registroId <= 0 || $transicaoId <= 0) {
            throw new \InvalidArgumentException('mudanca');
        }
    }

    /**
     * @param   int|null  $de    Estágio antes; null se não se sabe (o registro não tinha associação).
     * @param   int       $para  Estágio depois.
     *
     * @return  self  Cópia com os estágios.
     */
    public function entre(?int $de, int $para): self
    {
        if ($para <= 0) {
            throw new \InvalidArgumentException('para');
        }

        $copia              = clone $this;
        $copia->deEstagio   = $de;
        $copia->paraEstagio = $para;

        return $copia;
    }

    public function deEstagio(): ?int
    {
        return $this->deEstagio;
    }

    /**
     * @throws  \LogicException  Sem entre(): a mudança não está completa.
     */
    public function paraEstagio(): int
    {
        return $this->paraEstagio ?? throw new \LogicException('MudancaDeStatus sem entre()');
    }
}
