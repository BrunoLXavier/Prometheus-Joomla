<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

/**
 * O que a tela Delegar a condução envia: a prospecção, a área da fila (vazia: a principal da prospecção), o escolhido
 * (0 na fila esgotada sem designar) e a justificativa. Na execução já aceita, também o motivo da troca do responsável
 * (RN-35, decisão 4C), que entra por comMotivoDaTroca(): o construtor fica no limite de quatro parâmetros.
 */
final class PedidoDeDelegacao
{
    private string $motivoDaTroca = '';

    public function __construct(
        public readonly int $prospeccaoId,
        public readonly string $area,
        public readonly int $colaboradorId,
        public readonly string $justificativa
    ) {
    }

    public function comMotivoDaTroca(string $motivo): self
    {
        $copia                = clone $this;
        $copia->motivoDaTroca = $motivo;

        return $copia;
    }

    public function motivoDaTroca(): string
    {
        return $this->motivoDaTroca;
    }
}
