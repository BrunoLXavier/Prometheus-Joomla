<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

/**
 * Pedido de cancelar uma vigência agendada.
 */
final class PedidoDeCancelamento
{
    /**
     * @param   int     $parametroId  Parâmetro.
     * @param   int     $vigenciaId   Vigência a cancelar.
     * @param   int     $usuarioId    Quem cancela.
     * @param   string  $motivo       Por que cancela.
     */
    public function __construct(
        public readonly int $parametroId,
        public readonly int $vigenciaId,
        public readonly int $usuarioId,
        public readonly string $motivo
    ) {
    }
}
