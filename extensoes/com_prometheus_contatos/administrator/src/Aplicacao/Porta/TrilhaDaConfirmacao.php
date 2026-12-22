<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao\Porta;

/**
 * Porta da linha da trilha da Auditoria que registra a confirmação do pedido de privacidade pelo titular.
 */
interface TrilhaDaConfirmacao
{
    /**
     * @param   int  $pedidoId   O pedido confirmado.
     * @param   int  $usuarioId  Quem confirmou; 0 para o visitante sem conta.
     */
    public function registrar(int $pedidoId, int $usuarioId): void;
}
