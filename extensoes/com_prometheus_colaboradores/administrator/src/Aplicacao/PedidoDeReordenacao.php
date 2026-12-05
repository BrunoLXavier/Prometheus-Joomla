<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

/**
 * A ordem nova de uma fila, como veio da tela "Filas por área" (RN-37, decisão 4A).
 */
final class PedidoDeReordenacao
{
    /**
     * @param   int        $filaId      A fila.
     * @param   list<int>  $ordem       Os colaboradores, na ordem nova.
     * @param   int        $versaoLida  A versão da fila quando a tela abriu.
     * @param   string     $motivo      Por que muda (vai para a trilha).
     */
    public function __construct(
        public readonly int $filaId,
        public readonly array $ordem,
        public readonly int $versaoLida,
        public readonly string $motivo
    ) {
    }
}
