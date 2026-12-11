<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

/**
 * O resultado da avaliação de temperatura (D-28): a soma das respostas, o fator de tempo, os pontos (soma × fator), o
 * mínimo para Quente que valia e a temperatura.
 */
final class AvaliacaoDaTemperatura
{
    public function __construct(
        public readonly int $soma,
        public readonly string $fator,
        public readonly string $pontos,
        public readonly string $minimoQuente
    ) {
    }

    public function temperatura(): string
    {
        return bccomp($this->pontos, $this->minimoQuente, 3) >= 0 ? Temperatura::QUENTE : Temperatura::FRIA;
    }
}
