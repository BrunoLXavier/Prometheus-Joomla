<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

/**
 * O fim de uma delegação ou de uma sugestão: a situação nova, o motivo (recusa e cancelamento) e, na sugestão
 * assumida, quem a assumiu.
 */
final class Resposta
{
    public function __construct(
        public readonly string $situacao,
        public readonly ?string $motivo = null,
        public readonly int $colaboradorId = 0
    ) {
    }
}
