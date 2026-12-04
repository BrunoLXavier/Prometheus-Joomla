<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Biblioteca;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Valor\Cotacao;
use Prometheus\Biblioteca\Valor\CotacaoAusente;
use Prometheus\Biblioteca\Valor\CotacaoParaOutraMoeda;
use Prometheus\Biblioteca\Valor\CotacoesDiferentes;
use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Biblioteca\Valor\Moeda;
use Prometheus\Biblioteca\Valor\ParDeMoedas;

final class DinheiroTest extends TestCase
{
    private Moeda $brl;

    private Moeda $usd;

    protected function setUp(): void
    {
        $this->brl = new Moeda('BRL', 2);
        $this->usd = new Moeda('USD', 2);
    }

    #[Test]
    #[TestDox('RD-08: guarda o valor em decimal exato, com quatro casas, junto da moeda')]
    public function guardaDecimalExatoComMoeda(): void
    {
        $dinheiro = Dinheiro::fromString('10.5', $this->brl);

        self::assertSame('10.5000', $dinheiro->valor());
        self::assertSame('BRL', $dinheiro->moeda()->codigoIso);
        self::assertNull($dinheiro->cotacao());
    }

    #[Test]
    #[TestDox('RD-08: soma em decimal, sem o erro do ponto flutuante (0,1 + 0,2 = 0,3)')]
    public function somaSemPontoFlutuante(): void
    {
        $soma = Dinheiro::fromString('0.1', $this->brl)->somar(Dinheiro::fromString('0.2', $this->brl));

        self::assertSame('0.3000', $soma->valor());
    }

    /**
     * @return  array<string, array{string}>
     */
    public static function valoresInvalidos(): array
    {
        return [
            'vírgula'         => ['1,5'],
            'notação de float' => ['1e3'],
            'vazio'           => [''],
            'cinco casas'     => ['1.00001'],
            'ponto no fim'    => ['1.'],
        ];
    }

    #[Test]
    #[DataProvider('valoresInvalidos')]
    #[TestDox('RD-08: recusa valor que não é decimal com ponto e até quatro casas ($valor)')]
    public function recusaValorInvalido(string $valor): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Dinheiro::fromString($valor, $this->brl);
    }

    #[Test]
    #[TestDox('RD-16: recusa cotação de outra moeda que não a do valor')]
    public function recusaCotacaoDeOutraMoeda(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Dinheiro::fromString('1', $this->usd, $this->cotacao(new Moeda('EUR', 2), '6.1'));
    }

    #[Test]
    #[TestDox('RD-18: converte para a moeda base pela cotação gravada, arredondando a meia unidade para longe do zero')]
    public function converteParaABasePelaCotacaoGravada(): void
    {
        $dolares = Dinheiro::fromString('100', $this->usd, $this->cotacao($this->usd, '5.12345678'));

        $reais = $dolares->convertido($this->brl);

        self::assertSame('512.3457', $reais->valor());
        self::assertTrue($reais->moeda()->igual($this->brl));
        self::assertNull($reais->cotacao());
    }

    /**
     * @return  array<string, array{string, string, string}>
     */
    public static function arredondamentos(): array
    {
        return [
            'meia unidade positiva sobe'  => ['0.0001', '0.5', '0.0001'],
            'meia unidade negativa desce' => ['-0.0001', '0.5', '-0.0001'],
            'menos que meia fica'         => ['0.0001', '0.4', '0.0000'],
            'negativo exato'              => ['-2', '1.25', '-2.5000'],
        ];
    }

    #[Test]
    #[DataProvider('arredondamentos')]
    #[TestDox('RD-18: arredonda a conversão na quarta casa ($valor × $cotacao = $esperado)')]
    public function arredondaAConversao(string $valor, string $cotacao, string $esperado): void
    {
        $dinheiro = Dinheiro::fromString($valor, $this->usd, $this->cotacao($this->usd, $cotacao));

        self::assertSame($esperado, $dinheiro->convertido($this->brl)->valor());
    }

    #[Test]
    #[TestDox('RD-18: na própria moeda base, o valor convertido é o mesmo')]
    public function naMoedaBaseNaoConverte(): void
    {
        $reais = Dinheiro::fromString('7', $this->brl);

        self::assertSame($reais, $reais->convertido(new Moeda('BRL', 2)));
    }

    #[Test]
    #[TestDox('RD-16: fora da moeda base, converter sem cotação gravada é recusado')]
    public function recusaConverterSemCotacao(): void
    {
        $this->expectException(CotacaoAusente::class);

        Dinheiro::fromString('1', $this->usd)->convertido($this->brl);
    }

    #[Test]
    #[TestDox('RD-18: recusa converter pela cotação de outra moeda base')]
    public function recusaCotacaoParaOutraBase(): void
    {
        $paraEuro = new Cotacao(
            new ParDeMoedas($this->usd, new Moeda('EUR', 2)),
            '0.9',
            new \DateTimeImmutable('2026-12-01'),
            'manual'
        );

        $this->expectException(CotacaoParaOutraMoeda::class);

        Dinheiro::fromString('1', $this->usd, $paraEuro)->convertido($this->brl);
    }

    #[Test]
    #[TestDox('RD-15: recusa somar valores de moedas diferentes')]
    public function recusaSomarMoedasDiferentes(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Dinheiro::fromString('1', $this->brl)->somar(Dinheiro::fromString('1', $this->usd));
    }

    #[Test]
    #[TestDox('RD-18: recusa somar valores com cotações diferentes, que precisam da conversão antes')]
    public function recusaSomarCotacoesDiferentes(): void
    {
        $um    = Dinheiro::fromString('1', $this->usd, $this->cotacao($this->usd, '5'));
        $outro = Dinheiro::fromString('1', $this->usd, $this->cotacao($this->usd, '5.1'));
        $sem   = Dinheiro::fromString('1', $this->usd);

        foreach ([$outro, $sem] as $parcela) {
            try {
                $um->somar($parcela);
                self::fail('Somou cotações diferentes');
            } catch (CotacoesDiferentes) {
                self::addToAssertionCount(1);
            }
        }
    }

    #[Test]
    #[TestDox('RD-16: soma valores com a mesma cotação e a mantém')]
    public function somaComAMesmaCotacao(): void
    {
        $um    = Dinheiro::fromString('1.25', $this->usd, $this->cotacao($this->usd, '5'));
        $outro = Dinheiro::fromString('2', $this->usd, $this->cotacao($this->usd, '5.00'));

        $soma = $um->somar($outro);

        self::assertSame('3.2500', $soma->valor());
        self::assertSame('5', $soma->cotacao()?->valor);
    }

    private function cotacao(Moeda $de, string $valor): Cotacao
    {
        return new Cotacao(new ParDeMoedas($de, $this->brl), $valor, new \DateTimeImmutable('2026-12-01'), 'manual');
    }
}
