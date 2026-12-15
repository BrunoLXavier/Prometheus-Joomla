<?php

namespace Prometheus\Component\Delegacao\Administrator\Infraestrutura;

use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Conflito de gravação simultânea: leitura desatualizada (1020, MariaDB 11.6 ou mais) e impasse (1213; SQLSTATE 40001).
 * O mysqli dá o número no código da exceção; o PDO, no SQLSTATE e no errorInfo da exceção de baixo.
 */
final class ConflitoDeGravacao
{
    private const NUMEROS = [1020, 1213];

    public static function de(\Throwable $erro): ?DelegacaoRecusada
    {
        $baixo   = $erro->getPrevious();
        $pdo     = $baixo instanceof \PDOException ? ($baixo->errorInfo[1] ?? 0) : 0;
        $numeros = [$erro->getCode(), $baixo?->getCode(), $pdo];

        foreach ($numeros as $numero) {
            if (\in_array($numero, self::NUMEROS, true) || $numero === '40001' || $numero === 40001) {
                return new DelegacaoRecusada(DelegacaoRecusada::SIMULTANEA);
            }
        }

        return null;
    }
}
