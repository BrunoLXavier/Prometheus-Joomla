<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

/**
 * O que a tela Delegar a condução envia: a prospecção, a área da fila (vazia: a principal da prospecção), o escolhido
 * (0 na fila esgotada sem designar) e a justificativa.
 */
final class PedidoDeDelegacao
{
    public function __construct(
        public readonly int $prospeccaoId,
        public readonly string $area,
        public readonly int $colaboradorId,
        public readonly string $justificativa
    ) {
    }
}
