<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

/**
 * O que o titular digitou na página de confirmação do pedido de privacidade, e de onde veio.
 */
final class PedidoDeConfirmacao
{
    /**
     * @param   string  $email      O e-mail digitado.
     * @param   string  $codigo     O código digitado (só letras e números).
     * @param   string  $ip         O endereço IP de quem pede.
     * @param   int     $usuarioId  Quem pede; 0 para o visitante sem conta.
     */
    public function __construct(
        public readonly string $email,
        public readonly string $codigo,
        public readonly string $ip,
        public readonly int $usuarioId
    ) {
    }
}
