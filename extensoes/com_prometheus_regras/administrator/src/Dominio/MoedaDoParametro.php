<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

use Prometheus\Biblioteca\Valor\Dinheiro;

/**
 * A moeda nos parâmetros (RD-15): o código ISO 4217 de moeda_base e a moeda de um parâmetro em dinheiro, cujas casas
 * decimais são as da moeda no cadastro.
 */
final class MoedaDoParametro
{
    /**
     * @return  string  O código em maiúsculas.
     *
     * @throws  MoedaRecusada  FORMATO: não são três letras.
     */
    public static function codigo(string $valor): string
    {
        $codigo = strtoupper(trim($valor));

        return preg_match('/^[A-Z]{3}$/', $codigo) ? $codigo : throw new MoedaRecusada(MoedaRecusada::FORMATO);
    }

    /**
     * @throws  MoedaRecusada  SEM_MOEDA.
     */
    public static function exigirMoeda(?string $moeda): string
    {
        return $moeda === null || trim($moeda) === '' ? throw new MoedaRecusada(MoedaRecusada::SEM_MOEDA) : $moeda;
    }

    /**
     * @param   ?int  $casas  Casas da moeda no cadastro; null se ela não está lá.
     *
     * @throws  MoedaRecusada  FORA_DO_CADASTRO ou CASAS.
     */
    public static function exigirCasas(string $valor, ?int $casas): void
    {
        if ($casas === null) {
            throw new MoedaRecusada(MoedaRecusada::FORA_DO_CADASTRO);
        }

        if (Dinheiro::casas($valor) > $casas) {
            throw new MoedaRecusada(MoedaRecusada::CASAS);
        }
    }
}
