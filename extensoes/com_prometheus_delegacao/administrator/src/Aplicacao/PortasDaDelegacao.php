<?php

namespace Prometheus\Component\Delegacao\Administrator\Aplicacao;

use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\AvisosDaDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\Porta\RepositorioDeDelegacoes;

/**
 * O que os casos de uso da delegação usam, junto num objeto para ficarem no limite de quatro parâmetros (AGENTS.md,
 * seção 7).
 */
final class PortasDaDelegacao
{
    public function __construct(
        public readonly RepositorioDeDelegacoes $delegacoes,
        public readonly VizinhosDaDelegacao $vizinhos,
        public readonly TrilhaDaDelegacao $trilha,
        public readonly AvisosDaDelegacao $avisos
    ) {
    }
}
