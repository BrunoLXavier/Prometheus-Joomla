<?php

namespace Prometheus\Biblioteca\Valor;

/**
 * Quanto vale uma unidade da moeda na moeda base, numa data (RD-16, RD-17). Gravada no registro, não muda depois.
 */
final class Cotacao
{
    /**
     * @param   Moeda               $de     Moeda cotada.
     * @param   string              $valor  Valor de uma unidade na moeda base, decimal positivo com ponto.
     * @param   \DateTimeImmutable  $data   Data da cotação.
     * @param   string              $fonte  De onde veio (digitada, tabela de cotações, PTAX).
     */
    public function __construct(
        public readonly Moeda $de,
        public readonly string $valor,
        public readonly \DateTimeImmutable $data,
        public readonly string $fonte
    ) {
        if (!Dinheiro::decimalValido($valor) || bccomp($valor, '0', Dinheiro::ESCALA_DO_CALCULO) <= 0) {
            throw new \InvalidArgumentException('valor');
        }

        if (trim($fonte) === '') {
            throw new \InvalidArgumentException('fonte');
        }
    }
}
