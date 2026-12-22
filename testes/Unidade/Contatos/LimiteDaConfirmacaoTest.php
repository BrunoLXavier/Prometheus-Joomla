<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Contatos;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ResultadoDaConfirmacao;
use Prometheus\Testes\Unidade\Contatos\CenarioDaConfirmacao as C;

/**
 * O limite de tentativas da confirmação do pedido de privacidade sem conta (RS-21): por endereço IP e por e-mail,
 * na janela de minutos, contado antes de qualquer conferência, e a retenção das tentativas vencidas.
 */
final class LimiteDaConfirmacaoTest extends TestCase
{
    private C $cenario;

    protected function setUp(): void
    {
        $this->cenario = new C();
    }

    #[Test]
    #[TestDox('RS-21: a tentativa é gravada, por IP e por e-mail, antes de qualquer conferência do código')]
    public function contagemAntesDaConferencia(): void
    {
        $this->cenario->tentar('outra@exemplo.invalid', 'ABC123', '12:00');

        self::assertSame([2, 2], array_column($this->cenario->privacidade->conferencias, 'tentativas'));
        self::assertSame(['ip:' . C::IP, 'email:outra@exemplo.invalid'], $this->cenario->tentativas->chaves());
    }

    #[Test]
    #[TestDox('RS-21: a sexta tentativa do mesmo e-mail em 15 minutos, de outro IP, recusa até a primeira sair')]
    public function limitePorEmail(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $resultado = $this->cenario->tentar(C::EMAIL, 'XYZ999', '12:0' . $i, '198.51.100.' . $i);

            self::assertNull($resultado->liberaEm);
        }

        $resultado = $this->cenario->tentar(C::EMAIL, 'ABC123', '12:05', '198.51.100.9');

        self::assertEquals(ResultadoDaConfirmacao::noLimite(C::instante('12:15')), $resultado);
        self::assertSame([7 => 0], $this->cenario->privacidade->status());
    }

    #[Test]
    #[TestDox('RS-21: a sexta tentativa do mesmo IP em 15 minutos, com outro e-mail, recusa até a primeira sair')]
    public function limitePorIp(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $resultado = $this->cenario->tentar('pessoa' . $i . '@exemplo.invalid', 'XYZ999', '12:0' . $i);

            self::assertNull($resultado->liberaEm);
        }

        $resultado = $this->cenario->tentar(C::EMAIL, 'ABC123', '12:05');

        self::assertEquals(ResultadoDaConfirmacao::noLimite(C::instante('12:15')), $resultado);
        self::assertSame([7 => 0], $this->cenario->privacidade->status());
    }

    #[Test]
    #[TestDox('RS-21: as grafias que a busca junta, com outra caixa ou acento, contam no mesmo limite')]
    public function grafiasContamJuntas(): void
    {
        $grafias = ['Titular@exemplo.invalid', 'titulár@exemplo.invalid', 'TITULAR@EXEMPLO.INVALID',
            'titular@Exemplo.invalid', ' titular@exemplo.invalid '];

        foreach ($grafias as $i => $grafia) {
            $this->cenario->tentar($grafia, 'XYZ999', '12:0' . $i, '198.51.100.' . $i);
        }

        self::assertNotNull($this->cenario->tentar(C::EMAIL, 'ABC123', '12:05', '203.0.113.1')->liberaEm);
    }

    #[Test]
    #[TestDox('RS-21: o limite é o mesmo para o e-mail sem pedido, e a recusa no limite não diz se há pedido')]
    public function limiteSemPedido(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->cenario->tentar('outra@exemplo.invalid', 'XYZ999', '12:0' . $i, '198.51.100.' . $i);
        }

        self::assertEquals(
            ResultadoDaConfirmacao::noLimite(C::instante('12:15')),
            $this->cenario->tentar('outra@exemplo.invalid', 'XYZ999', '12:05', '203.0.113.1')
        );
    }

    #[Test]
    #[TestDox('RS-21: no limite, não confere o código e tira a tentativa recusada, que não empurra o prazo')]
    public function recusadaNoLimiteSai(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->cenario->tentar(C::EMAIL, 'XYZ999', '12:0' . $i);
        }

        $this->cenario->privacidade->conferencias = [];
        $linhas = \count($this->cenario->tentativas->linhas);

        self::assertEquals(C::instante('12:15'), $this->cenario->tentar(C::EMAIL, 'ABC123', '12:10')->liberaEm);
        self::assertEquals(C::instante('12:15'), $this->cenario->tentar(C::EMAIL, 'ABC123', '12:14')->liberaEm);
        self::assertSame([], $this->cenario->privacidade->conferencias);
        self::assertCount($linhas, $this->cenario->tentativas->linhas);
    }

    #[Test]
    #[TestDox('RS-21: a tentativa que saiu da janela de minutos não conta e é apagada')]
    public function janelaDeMinutos(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->cenario->tentar(C::EMAIL, 'XYZ999', '12:0' . $i);
        }

        $resultado = $this->cenario->tentar(C::EMAIL, 'ABC123', '12:15:01');

        self::assertTrue($resultado->confirmado);
        self::assertCount(8 + 2, $this->cenario->tentativas->linhas);
    }

    #[Test]
    #[TestDox('RS-21: chegando ao limite nas duas chaves, a recusa vale até a última delas liberar')]
    public function liberaPelaUltimaChave(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->cenario->tentar('pessoa' . $i . '@exemplo.invalid', 'XYZ999', '12:0' . $i);
            $this->cenario->tentar(C::EMAIL, 'XYZ999', '12:0' . ($i + 5), '198.51.100.' . $i);
        }

        self::assertEquals(C::instante('12:20'), $this->cenario->tentar(C::EMAIL, 'ABC123', '12:10')->liberaEm);
    }

    #[Test]
    #[TestDox('RS-21: sem os parâmetros do limite, não há confirmação nem tentativa gravada')]
    public function semParametros(): void
    {
        $this->cenario->limite = null;

        try {
            $this->cenario->tentar(C::EMAIL, 'ABC123', '12:00');
            self::fail('confirmou sem limite');
        } catch (\RuntimeException) {
            self::assertSame([], $this->cenario->tentativas->linhas);
            self::assertSame([7 => 0], $this->cenario->privacidade->status());
        }
    }

    #[Test]
    #[TestDox('RS-21: a rotina diária apaga as tentativas que saíram da janela e diz quantas')]
    public function retencao(): void
    {
        $this->cenario->tentar(C::EMAIL, 'XYZ999', '11:50');
        $this->cenario->tentar(C::EMAIL, 'XYZ999', '11:58');

        self::assertSame(2, $this->cenario->apagarVencidas('12:10'));
        self::assertCount(2, $this->cenario->tentativas->linhas);
    }
}
