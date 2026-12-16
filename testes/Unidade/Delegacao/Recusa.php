<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Delegacao;

use PHPUnit\Framework\TestCase;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;

/**
 * Confere a recusa da delegação pelo código.
 */
final class Recusa
{
    public static function esperar(TestCase $teste, string $codigo, \Closure $acao): void
    {
        try {
            $acao();
            $teste::fail('esperada a recusa ' . $codigo);
        } catch (DelegacaoRecusada $e) {
            $teste::assertSame($codigo, $e->codigo);
        }
    }
}
