<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\CodigoDoPedido;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\LimiteDaConfirmacao;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\PedidosDePrivacidade;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\TentativasDeConfirmacao;

/**
 * As portas da conferência do pedido de privacidade, num objeto só (limite de quatro parâmetros, AGENTS.md, seção 7).
 */
final class PortasDaConfirmacao
{
    public function __construct(
        public readonly PedidosDePrivacidade $pedidos,
        public readonly TentativasDeConfirmacao $tentativas,
        public readonly CodigoDoPedido $codigo,
        public readonly LimiteDaConfirmacao $limite
    ) {
    }
}
