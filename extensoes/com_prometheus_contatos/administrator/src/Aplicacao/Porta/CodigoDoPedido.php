<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao\Porta;

/**
 * Porta da conferência do código de confirmação contra o hash guardado no pedido, a mesma do núcleo.
 */
interface CodigoDoPedido
{
    /**
     * @param   string  $codigo  O código digitado.
     * @param   string  $hash    O hash do pedido; vazio confere contra um hash qualquer, para o tempo de resposta não
     *                           dizer se há pedido pendente para o e-mail.
     */
    public function confere(string $codigo, string $hash): bool;
}
