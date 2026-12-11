<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta;

/**
 * Os avisos por e-mail (decisão 3B), depois da gravação: a falha do envio vai para o log e não desfaz nada.
 */
interface AvisosDaDelegacao
{
    /** A quem recebeu a delegação. */
    public function recebida(int $delegacaoId): void;

    /** A quem delegou, com o motivo. */
    public function recusada(int $delegacaoId): void;

    /** A quem recebeu e a quem delegou, menos quem cancelou. */
    public function cancelada(int $delegacaoId, int $usuarioId): void;
}
