<?php

namespace Prometheus\Component\Delegacao\Administrator\Dominio;

/**
 * Um colaborador da fila da área (RN-37), com a carga dele: na condução, as prospecções que conduz a partir da
 * Apresentação, mais as delegações de condução pendentes para ele (RN-34, RN-78); na execução, as execuções aceitas,
 * mais as pendentes (RN-35).
 */
final class Candidato
{
    /**
     * @param   int   $posicao    A posição na fila, a partir de 1.
     * @param   bool  $principal  Se a área é a principal dele (senão, de apoio).
     */
    public function __construct(
        public readonly int $colaboradorId,
        public readonly int $posicao,
        public readonly int $carga,
        public readonly bool $principal
    ) {
    }

    /**
     * RF-DEL-004: com a carga no limite ou acima, o colaborador está cheio.
     */
    public function cheio(int $limite): bool
    {
        return $this->carga >= $limite;
    }
}
