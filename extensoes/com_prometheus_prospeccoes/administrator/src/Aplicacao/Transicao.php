<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

/**
 * Uma transição do fluxo, pelo código dos status. A de exceção sai de qualquer status (fora do quadro).
 */
final class Transicao
{
    public function __construct(
        public readonly int $id,
        public readonly ?string $de,
        public readonly string $para,
        public readonly bool $excecao
    ) {
    }
}
