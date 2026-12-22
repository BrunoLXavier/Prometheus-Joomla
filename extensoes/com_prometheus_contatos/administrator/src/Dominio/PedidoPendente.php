<?php

namespace Prometheus\Component\Contatos\Administrator\Dominio;

/**
 * Pedido de privacidade do núcleo ainda pendente (status 0), com o código de confirmação guardado como hash e o
 * instante em que ele foi gerado (o envio do e-mail).
 */
final class PedidoPendente
{
    /**
     * @param   int                      $id              Número do pedido.
     * @param   string                   $hash            Hash do código; vazio se o pedido não tem código.
     * @param   \DateTimeImmutable|null  $codigoGeradoEm  Quando o código foi gerado; null se não tem.
     * @param   string                   $email           O e-mail gravado no pedido, como quem o registrou o digitou.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $hash,
        public readonly ?\DateTimeImmutable $codigoGeradoEm,
        public readonly string $email
    ) {
    }
}
