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
     */
    public function __construct(public readonly string $codigoIso, public readonly int $casas)
    {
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
