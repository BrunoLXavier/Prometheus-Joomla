<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use PHPUnit\Framework\TestCase;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * Confere a recusa de um caso de uso da prospecção pelo código.
 */
final class Recusa
{
    public static function esperar(TestCase $teste, string $codigo, \Closure $acao): void
    {
        try {
            $acao();
            $teste::fail('esperada a recusa ' . $codigo);
        } catch (ProspeccaoRecusada $e) {
            $teste::assertSame($codigo, $e->codigo);
        }
    }
}
