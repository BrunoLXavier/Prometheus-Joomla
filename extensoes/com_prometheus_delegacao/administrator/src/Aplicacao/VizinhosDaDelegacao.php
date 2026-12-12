<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\ColaboradoresDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\ProspeccoesDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\RegrasDaDelegacao;

/**
 * O que a delegação pergunta aos outros componentes: a prospecção, os colaboradores e as filas, os parâmetros e os
 * domínios.
 */
final class VizinhosDaDelegacao
{
    public function __construct(
        public readonly ProspeccoesDaDelegacao $prospeccoes,
        public readonly ColaboradoresDaDelegacao $colaboradores,
        public readonly RegrasDaDelegacao $regras
    ) {
    }
}
