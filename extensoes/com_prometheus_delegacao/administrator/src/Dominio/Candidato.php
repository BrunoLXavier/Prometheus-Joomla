<?php

namespace Prometheus\Component\Delegacao\Administrator\Dominio;

/**
 * Um colaborador da fila de condução da área (RN-37), com a carga dele (RN-34, RN-78): as prospecções que conduz a
 * partir da Apresentação, mais as delegações pendentes para ele.
 */
final class Candidato
{
    /**
     * @param   int   $posicao    A posição na fila, a partir de 1.
     * @param   bool  $principal  Se a área é a principal dele (senão, de apoio).
     */
    public function __construct(
        public readonly int $colaboradorId,
        public readonly string $nome,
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
