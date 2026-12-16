<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Demandas;

use PHPUnit\Framework\TestCase;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;

/**
 * Confere a recusa da demanda: o código e, se pedida, a pergunta de que ela fala.
 */
final class Recusa
{
    public static function esperar(TestCase $teste, string $codigo, \Closure $acao, ?int $posicao = null): void
    {
        try {
            $acao();
            $teste::fail('esperada a recusa ' . $codigo);
        } catch (DemandaRecusada $e) {
            $teste::assertSame($codigo, $e->codigo);

            if ($posicao !== null) {
                $teste::assertSame($posicao, $e->posicao);
            }
        }
    }
}
