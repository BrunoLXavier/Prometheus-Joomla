<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Biblioteca\Parametro\Vigencia;

/**
 * Pedido de nova vigência de um parâmetro, como a tela o enviou: o valor ainda no formato da tela (sem os separadores
 * do idioma), o início à meia-noite do dia escolhido, no fuso de quem agenda, e sem fim.
 */
final class PedidoDeVigencia
{
    /**
     * @param   int       $parametroId  Parâmetro.
     * @param   int       $usuarioId    Quem agenda.
     * @param   Vigencia  $vigencia     Valor, início e motivo pedidos.
     */
    public function __construct(
        public readonly int $parametroId,
        public readonly int $usuarioId,
        public readonly Vigencia $vigencia
    ) {
    }
}
