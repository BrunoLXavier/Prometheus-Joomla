<?php

namespace Prometheus\Biblioteca\Valor;

/**
 * Moeda pelo código ISO 4217 (RD-15). As casas decimais servem à exibição; o cálculo usa sempre a escala do Dinheiro.
 */
final class Moeda
{
    /**
     * @param   string  $codigoIso  Código ISO 4217, três letras maiúsculas (BRL, USD, EUR).
     * @param   int     $casas      Casas decimais da moeda, de 0 a Dinheiro::ESCALA.
     * @param   string  $simbolo    O símbolo do cadastro de moedas (R$, US$), para a tela; vazio, vale o código.
     */
    public function __construct(
        public readonly string $codigoIso,
        public readonly int $casas,
        public readonly string $simbolo = ''
    ) {
        if (!preg_match('/^[A-Z]{3}$/', $codigoIso)) {
            throw new \InvalidArgumentException('codigoIso');
        }

        if ($casas < 0 || $casas > Dinheiro::ESCALA) {
            throw new \InvalidArgumentException('casas');
        }
    }

    public function igual(self $outra): bool
    {
        return $this->codigoIso === $outra->codigoIso;
    }
}
