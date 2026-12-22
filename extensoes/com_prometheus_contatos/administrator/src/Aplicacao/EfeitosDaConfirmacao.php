<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\AvisoDaConfirmacao;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\TrilhaDaConfirmacao;

/**
 * O que a confirmação grava além do pedido: a linha da trilha, na mesma transação, e depois o aviso do núcleo.
 */
final class EfeitosDaConfirmacao
{
    public function __construct(
        public readonly Transacao $transacao,
        public readonly TrilhaDaConfirmacao $trilha,
        public readonly AvisoDaConfirmacao $aviso
    ) {
    }
}
