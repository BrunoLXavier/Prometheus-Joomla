<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\FluxoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\RepositorioDeProspeccoes;

/**
 * As portas de que os casos de uso da prospecção precisam, juntas (objeto nomeado no lugar de muitos parâmetros).
 */
final class PortasDaProspeccao
{
    public function __construct(
        public readonly RepositorioDeProspeccoes $prospeccoes,
        public readonly FluxoDaProspeccao $fluxo,
        public readonly VizinhosDaProspeccao $vizinhos,
        public readonly TrilhaDaProspeccao $trilha
    ) {
    }
}
