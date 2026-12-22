<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Contatos;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ResultadoDaConfirmacao;
use Prometheus\Testes\Unidade\Contatos\CenarioDaConfirmacao as C;

/**
 * Confirmação do pedido de privacidade pelo titular sem conta (RS-21, RD-04): a conferência do núcleo com o e-mail
 * digitado e a mesma recusa para toda falha, haja ou não pedido.
 */
final class ConfirmarPedidoDePrivacidadeTest extends TestCase
{
    private C $cenario;

    protected function setUp(): void
    {
        $this->cenario = new C();
    }

    #[Test]
    #[TestDox('RS-21: com o e-mail e o código certos, confirma o pedido, registra na trilha quem pediu e avisa')]
    public function confirma(): void
    {
        $this->cenario->usuarioId = 42;
        $resultado = $this->cenario->tentar(C::EMAIL, 'ABC123', '12:00');

        self::assertEquals(ResultadoDaConfirmacao::confirmado(), $resultado);
        self::assertSame([7 => 1], $this->cenario->privacidade->status());
        self::assertSame([[7, 42]], $this->cenario->efeitos->trilha);
        self::assertSame([7], $this->cenario->efeitos->avisos);
        self::assertSame(1, $this->cenario->transacao->confirmadas);
    }

    #[Test]
    #[TestDox('RS-21: o e-mail confere sem caixa, sem acento e sem os espaços das pontas, também os do Unicode')]
    public function emailNaFormaDaBusca(): void
    {
        $resultado = $this->cenario->tentar("\u{3000} Titulár@Exemplo.INVALID\u{00A0}", 'ABC123', '12:00');

        self::assertTrue($resultado->confirmado);
        self::assertSame(['ip:' . C::IP, 'email:' . C::EMAIL], $this->cenario->tentativas->chaves());
    }

    /**
     * @return  array<string, array{string, string}>
     */
    public static function falhas(): array
    {
        return [
            'e-mail sem pedido'  => ['outra@exemplo.invalid', 'ABC123'],
            'código errado'      => [C::EMAIL, 'XYZ999'],
            'e-mail vazio'       => ['  ', 'ABC123'],
        ];
    }

    #[Test]
    #[DataProvider('falhas')]
    #[TestDox('RS-21: e-mail ou código errados dão a recusa única, sem dizer se há pedido, e não mexem no pedido')]
    public function recusaUnica(string $email, string $codigo): void
    {
        $resultado = $this->cenario->tentar($email, $codigo, '12:00');

        self::assertEquals(ResultadoDaConfirmacao::recusado(), $resultado);
        self::assertNull($resultado->liberaEm);
        self::assertSame([7 => 0], $this->cenario->privacidade->status());
        self::assertSame([], $this->cenario->efeitos->trilha);
        self::assertSame([], $this->cenario->efeitos->avisos);
    }

    #[Test]
    #[TestDox('RS-21: o código vencido dá a mesma recusa e invalida o pedido, como o núcleo')]
    public function vencido(): void
    {
        $resultado = $this->cenario->tentar(C::EMAIL, 'ABC123', '2026-12-23 12:00:00');

        self::assertEquals(ResultadoDaConfirmacao::recusado(), $resultado);
        self::assertSame([7 => -1], $this->cenario->privacidade->status());
        self::assertSame([], $this->cenario->efeitos->avisos);
    }

    #[Test]
    #[TestDox('RS-21: o pedido que outra requisição já confirmou dá a mesma recusa, sem trilha nem aviso')]
    public function outraJaConfirmou(): void
    {
        $this->cenario->privacidade->outraJaConfirmou = true;

        self::assertEquals(ResultadoDaConfirmacao::recusado(), $this->cenario->tentar(C::EMAIL, 'ABC123', '12:00'));
        self::assertSame([], $this->cenario->efeitos->trilha);
        self::assertSame([], $this->cenario->efeitos->avisos);
    }

    #[Test]
    #[TestDox('RS-21: falha da trilha desfaz a confirmação e não avisa')]
    public function trilhaFalha(): void
    {
        $this->cenario->efeitos->trilhaFalha = true;

        try {
            $this->cenario->tentar(C::EMAIL, 'ABC123', '12:00');
            self::fail('a falha da trilha sumiu');
        } catch (\RuntimeException) {
            self::assertSame([7 => 0], $this->cenario->privacidade->status());
            self::assertSame(1, $this->cenario->transacao->desfeitas);
            self::assertSame([], $this->cenario->efeitos->avisos);
        }
    }

    #[Test]
    #[TestDox('RS-21: confere o código o mesmo número de vezes haja ou não pedido, e mais quando há mais pedidos')]
    public function mesmasConferencias(): void
    {
        $this->cenario->tentar('outra@exemplo.invalid', 'ABC123', '12:00');
        self::assertSame(['', ''], array_column($this->cenario->privacidade->conferencias, 'hash'));

        $this->cenario->privacidade->conferencias = [];
        $this->cenario->tentar(C::EMAIL, 'ABC123', '12:00');
        self::assertSame(['hash:ABC123', ''], array_column($this->cenario->privacidade->conferencias, 'hash'));

        $this->cenario->privacidade->pedido(8, C::EMAIL, 'DEF456', '2026-12-22 10:00:00');
        $this->cenario->privacidade->pedido(9, C::EMAIL, 'GHI789', '2026-12-22 10:00:00');
        $this->cenario->privacidade->conferencias = [];
        $this->cenario->tentar(C::EMAIL, 'GHI789', '12:00');
        self::assertCount(2, $this->cenario->privacidade->conferencias);
        self::assertSame([7 => 1, 8 => 0, 9 => 1], $this->cenario->privacidade->status());
    }
}
