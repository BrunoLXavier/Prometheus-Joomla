<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao\Porta;

/**
 * Porta do que o núcleo faz depois de confirmar um pedido: a linha no registro de ações e o aviso aos administradores.
 * Falha aqui não desfaz a confirmação, como no núcleo.
 */
interface AvisoDaConfirmacao
{
    public function avisar(int $pedidoId): void;
}
