<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\FilasDasAreas;

/**
 * O que os casos de uso que mudam as filas usam: as filas, a reserva, a trilha e o relógio (a hora da entrada).
 * Junto num objeto para os casos de uso ficarem no limite de quatro parâmetros (AGENTS.md, seção 7).
 */
final class PortasDasFilas
{
    public function __construct(
        public readonly FilasDasAreas $filas,
        public readonly ReservaDasFilas $reserva,
        public readonly Auditoria $auditoria,
        public readonly Relogio $relogio
    ) {
    }
}
