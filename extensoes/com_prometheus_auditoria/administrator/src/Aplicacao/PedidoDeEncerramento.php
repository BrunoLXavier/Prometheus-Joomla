<?php

namespace Prometheus\Component\Auditoria\Administrator\Aplicacao;

/**
 * Pedido de encerrar o bloqueio de edição de um registro (RF-BAS-006).
 */
final class PedidoDeEncerramento
{
    /**
     * @param   string  $contexto   com_prometheus_<capacidade>.<entidade>.
     * @param   int     $id         Registro.
     * @param   int     $usuarioId  Quem encerra.
     * @param   string  $motivo     Por que encerra; obrigatório.
     */
    public function __construct(
        public readonly string $contexto,
        public readonly int $id,
        public readonly int $usuarioId,
        public readonly string $motivo
    ) {
    }
}
