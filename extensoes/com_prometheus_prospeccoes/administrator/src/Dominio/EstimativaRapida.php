<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

use Prometheus\Biblioteca\Valor\Dinheiro;

/**
 * A estimativa rápida da Solução técnica (RN-62, RF-TEC-001): a faixa de custo, mínima e máxima, em dinheiro com
 * moeda (fora da moeda base, com a cotação gravada), e o prazo em meses. Completa com as três.
 */
final class EstimativaRapida
{
    public function __construct(
        public readonly ?Dinheiro $minima,
        public readonly ?Dinheiro $maxima,
        public readonly ?int $prazoMeses
    ) {
    }

    public function completa(): bool
    {
        return $this->minima !== null && $this->maxima !== null && ($this->prazoMeses ?? 0) > 0;
    }
}
