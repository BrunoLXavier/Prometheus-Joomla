<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao\Porta;

use Prometheus\Component\Contatos\Administrator\Dominio\PedidoPendente;

/**
 * Porta dos pedidos de privacidade do núcleo (#__privacy_requests), lidos e gravados como o ConfirmModel do
 * com_privacy.
 */
interface PedidosDePrivacidade
{
    /**
     * @return  list<PedidoPendente>  Os pedidos pendentes (status 0) do e-mail, sem diferença de maiúsculas.
     */
    public function pendentesDoEmail(string $email): array;

    /**
     * A forma do e-mail na colação da busca dos pedidos: as grafias que a busca junta (caixa, acento, ß e ss) dão a
     * mesma forma, haja ou não pedido com elas.
     */
    public function formaDoEmail(string $email): string;

    /**
     * Passa o pedido a confirmado (status 1) e limpa o código, só se ele ainda está pendente.
     *
     * @return  bool  false se outra requisição já o tirou de pendente.
     */
    public function confirmar(int $id): bool;

    /**
     * Invalida o pedido pendente cujo código venceu (status -1, sem código), como o núcleo.
     */
    public function invalidar(int $id): void;
}
