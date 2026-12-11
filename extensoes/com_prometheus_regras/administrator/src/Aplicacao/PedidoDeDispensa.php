<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Component\Regras\Administrator\Dominio\RegistroDispensado;

/**
 * Pedido de dispensar um requisito da transição para um registro (RN-71, decisão 5B).
 */
final class PedidoDeDispensa
{
    /**
     * @param   int                 $requisitoId  Requisito da transição (#__prometheus_regras_requisito_transicao).
     * @param   RegistroDispensado  $registro     Registro que fica dispensado.
     * @param   int                 $usuarioId    Quem concede.
     * @param   string              $motivo       Por que dispensa; obrigatório.
     */
    public function __construct(
        public readonly int $requisitoId,
        public readonly RegistroDispensado $registro,
        public readonly int $usuarioId,
        public readonly string $motivo
    ) {
    }
}
