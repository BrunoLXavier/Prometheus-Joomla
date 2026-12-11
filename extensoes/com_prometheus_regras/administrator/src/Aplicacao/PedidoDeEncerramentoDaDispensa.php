<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

/**
 * Pedido de encerrar à mão uma dispensa ativa, antes de o registro sair da etapa.
 */
final class PedidoDeEncerramentoDaDispensa
{
    /**
     * @param   int     $dispensaId  Dispensa.
     * @param   int     $usuarioId   Quem encerra: quem concedeu ou o Administrador.
     * @param   string  $motivo      Por que encerra; obrigatório.
     */
    public function __construct(
        public readonly int $dispensaId,
        public readonly int $usuarioId,
        public readonly string $motivo
    ) {
    }
}
