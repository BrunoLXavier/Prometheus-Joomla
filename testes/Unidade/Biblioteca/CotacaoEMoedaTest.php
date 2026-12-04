<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Biblioteca;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Valor\Cotacao;
use Prometheus\Biblioteca\Valor\Moeda;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Biblioteca\Valor\MotivoVazio;
use Prometheus\Biblioteca\Valor\ParDeMoedas;

final class CotacaoEMoedaTest extends TestCase
{
    #[Test]
    #[TestDox('RD-15: a moeda tem código ISO 4217 de três letras maiúsculas e até quatro casas')]
    public function moedaValida(): void
    {
        $moeda = new Moeda('JPY', 0);

        self::assertSame('JPY', $moeda->codigoIso);
        self::assertTrue($moeda->igual(new Moeda('JPY', 2)));
        self::assertFalse($moeda->igual(new Moeda('BRL', 2)));
    }

    /**
     * @return  array<string, array{string, int}>
     */
    public static function moedasInvalidas(): array
    {
        return [
            'minúsculas'      => ['brl', 2],
            'duas letras'     => ['BR', 2],
            'casas negativas' => ['BRL', -1],
            'cinco casas'     => ['BRL', 5],
        ];
    }

    #[Test]
    #[DataProvider('moedasInvalidas')]
    #[TestDox('RD-15: recusa moeda fora do ISO 4217 ou com casas fora de 0 a 4 ($codigo, $casas)')]
    public function recusaMoedaInvalida(string $codigo, int $casas): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Moeda($codigo, $casas);
    }

    #[Test]
    #[TestDox('RD-16: recusa par de cotação com a mesma moeda dos dois lados')]
    public function recusaParDaMesmaMoeda(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ParDeMoedas(new Moeda('BRL', 2), new Moeda('BRL', 2));
    }

    /**
     * @return  array<string, array{string, string}>
     */
    public static function cotacoesInvalidas(): array
    {
        return [
            'com vírgula'  => ['5,1', 'manual'],
            'nove casas'   => ['5.123456789', 'manual'],
            'zero'         => ['0', 'manual'],
            'negativa'     => ['-5', 'manual'],
            'sem fonte'    => ['5', '  '],
        ];
    }

    #[Test]
    #[DataProvider('cotacoesInvalidas')]
    #[TestDox('RD-17: recusa cotação que não é decimal positivo de até oito casas, ou sem fonte ($valor)')]
    public function recusaCotacaoInvalida(string $valor, string $fonte): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Cotacao($this->par(), $valor, new \DateTimeImmutable('2026-12-01'), $fonte);
    }

    #[Test]
    #[TestDox('RD-16: duas cotações são iguais com o mesmo par, valor decimal e data')]
    public function comparaCotacoes(): void
    {
        $data  = new \DateTimeImmutable('2026-12-01');
        $uma   = new Cotacao($this->par(), '5.1', $data, 'manual');
        $outra = new Cotacao($this->par(), '5.10000000', $data, 'PTAX');

        self::assertTrue($uma->igual($outra));
        self::assertFalse($uma->igual(new Cotacao($this->par(), '5.1', $data->modify('+1 day'), 'manual')));
        self::assertFalse($uma->igual(new Cotacao($this->par(), '5.2', $data, 'manual')));
    }

    #[Test]
    #[TestDox('RD-10: o motivo da inativação vem sem os espaços das pontas')]
    public function motivoSemEspacos(): void
    {
        self::assertSame('duplicado', (new Motivo("  duplicado \n"))->texto);
    }

    #[Test]
    #[TestDox('RD-10: recusa motivo vazio ou só com espaços')]
    public function recusaMotivoVazio(): void
    {
        $this->expectException(MotivoVazio::class);

        new Motivo(" \t ");
    }

    private function par(): ParDeMoedas
    {
        return new ParDeMoedas(new Moeda('USD', 2), new Moeda('BRL', 2));
    }
}
