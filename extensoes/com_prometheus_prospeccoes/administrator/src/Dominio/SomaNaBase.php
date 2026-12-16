<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Dominio;

use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Biblioteca\Valor\Moeda;

/**
 * A soma de valores em dinheiro na moeda base, cada um convertido pela cotação gravada (RD-18), em decimal,
 * arredondada nas casas da moeda base (em centavos): a das fontes de receita (RN-28) e a das receitas por ano (RN-30).
 */
final class SomaNaBase
{
    /**
     * @param   array<array-key, Dinheiro>  $valores
     *
     * @return  string|null  null sem valores ou com um que não se converte (sem cotação).
     */
    public static function de(array $valores, Moeda $base): ?string
    {
        if ($valores === []) {
            return null;
        }

        $soma = '0';

        foreach ($valores as $valor) {
            $naBase = self::convertido($valor, $base);

            if ($naBase === null) {
                return null;
            }

            $soma = bcadd($soma, $naBase, 4);
        }

        return ValorDaProspeccao::arredondar($soma, $base->casas);
    }

    /**
     * @return  string|null  O valor na moeda base, com 4 casas; null sem a cotação.
     */
    public static function convertido(Dinheiro $valor, Moeda $base): ?string
    {
        try {
            return $valor->convertido($base)->valor();
        } catch (\DomainException | \InvalidArgumentException) {
            return null;
        }
    }
}
