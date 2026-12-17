<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

/**
 * O responsável pela execução que o aceite da delegação grava (C31): o colaborador, a data da delegação (AAAA-MM-DD)
 * e, na troca do responsável, o motivo que a Delegação exigiu (RN-35, decisão 4C); vazio na primeira delegação.
 */
final class ResponsavelNovo
{
    public function __construct(
        public readonly int $colaboradorId,
        public readonly string $data,
        public readonly string $motivoDaTroca = ''
    ) {
    }
}
