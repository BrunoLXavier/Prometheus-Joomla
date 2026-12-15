<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao;

use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\ColaboradoresDaDemanda;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\ProspeccoesDaDemanda;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\RegrasDoQuestionario;

/**
 * O que as demandas pedem a outros componentes: as Prospecções, os Colaboradores e os domínios e o parâmetro do
 * questionário.
 */
final class VizinhosDaDemanda
{
    public function __construct(
        public readonly ProspeccoesDaDemanda $prospeccoes,
        public readonly RegrasDoQuestionario $regras,
        public readonly ColaboradoresDaDemanda $colaboradores
    ) {
    }
}
