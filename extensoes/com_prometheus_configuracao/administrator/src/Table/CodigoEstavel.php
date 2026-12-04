<?php

namespace Prometheus\Component\Configuracao\Administrator\Table;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Código estável de domínio e de valor: o código guarda o valor nos registros e não muda depois de criado. Sem ponto,
 * para não colidir com os domínios reservados do evento onPrometheusUsoDoValor.
 */
final class CodigoEstavel
{
    public static function valido(string $codigo): bool
    {
        return (bool) preg_match('/^[a-z][a-z0-9_]{0,99}$/', $codigo);
    }

    /**
     * O código do valor pode começar por algarismo: o da subclasse da CNAE são os 7 dígitos dela (C06, C35). A
     * reserva do evento só vale para o código do domínio.
     */
    public static function validoParaValor(string $codigo): bool
    {
        return (bool) preg_match('/^[a-z0-9][a-z0-9_]{0,99}$/', $codigo);
    }
}
