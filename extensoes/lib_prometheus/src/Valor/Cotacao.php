<?php

namespace Prometheus\Biblioteca\Valor;

/**
 * Quanto vale uma unidade da moeda cotada na moeda base, numa data (RD-16, RD-17). Gravada no registro, não muda
 * depois.
 */
final class Cotacao
{
    /**
     * Casas decimais aceitas no valor da cotação.
     */
    public const CASAS = 8;

    /**
     * @param   ParDeMoedas         $par    Moeda cotada e moeda base.
     * @param   string              $valor  Valor de uma unidade na moeda base, decimal positivo com ponto e até CASAS
     *                                      casas.
     * @param   \DateTimeImmutable  $data   Data da cotação.
     * @param   string              $fonte  De onde veio (digitada, tabela de cotações, PTAX).
     */
    public function __construct(
        public readonly ParDeMoedas $par,
        public readonly string $valor,
        public readonly \DateTimeImmutable $data,
        public readonly string $fonte
    ) {
        if (!Dinheiro::decimalValido($valor)) {
            throw new \InvalidArgumentException('valor: decimal com ponto esperado');
        }

        if (Dinheiro::casas($valor) > self::CASAS) {
            throw new \InvalidArgumentException('valor: até ' . self::CASAS . ' casas decimais');
        }

        if (bccomp($valor, '0', self::CASAS) <= 0) {
            throw new \InvalidArgumentException('valor: precisa ser positivo');
        }

        if (trim($fonte) === '') {
            throw new \InvalidArgumentException('fonte');
        }
    }

    /**
     * Mesma cotação: mesmo par, mesmo valor (comparado como decimal) e mesma data.
     */
    public function igual(self $outra): bool
    {
        return $this->par->igual($outra->par)
            && bccomp($this->valor, $outra->valor, self::CASAS) === 0
            && $this->data == $outra->data;
    }
}
