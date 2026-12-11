<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao;

use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\RepositorioDeDemandas;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\RepositorioDoQuestionario;

/**
 * As portas dos casos de uso das demandas, juntas para cada construtor ficar no limite de parâmetros.
 */
final class PortasDaDemanda
{
    public function __construct(
        public readonly RepositorioDoQuestionario $questionario,
        public readonly RepositorioDeDemandas $demandas,
        public readonly VizinhosDaDemanda $vizinhos,
        public readonly TrilhaDaDemanda $trilha
    ) {
    }
}
