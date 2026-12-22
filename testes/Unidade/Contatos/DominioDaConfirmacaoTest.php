<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Contatos;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Contatos\Administrator\Dominio\ConfirmacaoDoPedido;
use Prometheus\Component\Contatos\Administrator\Dominio\LimiteDeTentativas;
use Prometheus\Component\Contatos\Administrator\Dominio\PedidoPendente;

/**
 * A conferência do pedido de privacidade sem conta e o limite de tentativas (RS-21, RD-04).
 */
final class DominioDaConfirmacaoTest extends TestCase
{
    #[Test]
    #[TestDox('RS-21: o limite de tentativas recusa máximo ou janela menor que 1')]
    public function limiteRecusaZero(): void
    {
        foreach ([[0, 15], [5, 0]] as [$maximo, $minutos]) {
            try {
                new LimiteDeTentativas($maximo, $minutos);
                self::fail('aceitou ' . $maximo . '/' . $minutos);
            } catch (\InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    #[Test]
    #[TestDox('RS-21: a janela termina agora e começa tantos minutos antes')]
    public function inicioDaJanela(): void
    {
        $limite = new LimiteDeTentativas(5, 15);

        self::assertEquals($this->instante('11:45'), $limite->inicioDaJanela($this->instante('12:00')));
    }

    #[Test]
    #[TestDox('RS-21: abaixo do máximo a tentativa cabe; no máximo, a próxima cabe quando a mais antiga que conta sai')]
    public function liberaEm(): void
    {
        $limite = new LimiteDeTentativas(2, 15);

        self::assertNull($limite->liberaEm([]));
        self::assertNull($limite->liberaEm([$this->instante('12:01')]));
        self::assertEquals(
            $this->instante('12:18'),
            $limite->liberaEm([$this->instante('12:05'), $this->instante('12:01'), $this->instante('12:03')])
        );
    }

    #[Test]
    #[TestDox('RS-21: pedido sem código ou sem o instante do código não se confirma')]
    public function semCodigo(): void
    {
        $agora = $this->instante('12:00');

        self::assertSame(
            ConfirmacaoDoPedido::RECUSAR,
            ConfirmacaoDoPedido::decidir(new PedidoPendente(1, '', $this->instante('11:00')), $agora)
        );
        self::assertSame(
            ConfirmacaoDoPedido::RECUSAR,
            ConfirmacaoDoPedido::decidir(new PedidoPendente(1, 'hash', null), $agora)
        );
    }

    #[Test]
    #[TestDox('RS-21: o código vale 24 horas, como no núcleo; depois disso, venceu')]
    public function prazoDoCodigo(): void
    {
        $pedido = new PedidoPendente(1, 'hash', $this->instante('12:00'));
        $hoje   = $this->instante('12:00');
        $amanha = new \DateTimeImmutable('2026-12-23 12:00:00', new \DateTimeZone('UTC'));

        self::assertSame(ConfirmacaoDoPedido::CONFIRMAR, ConfirmacaoDoPedido::decidir($pedido, $hoje));
        self::assertSame(ConfirmacaoDoPedido::CONFIRMAR, ConfirmacaoDoPedido::decidir($pedido, $amanha));
        self::assertSame(
            ConfirmacaoDoPedido::VENCIDO,
            ConfirmacaoDoPedido::decidir($pedido, $amanha->modify('+1 second'))
        );
    }

    private function instante(string $hora): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-12-22 ' . $hora . ':00', new \DateTimeZone('UTC'));
    }
}
