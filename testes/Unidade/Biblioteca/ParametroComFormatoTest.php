<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Biblioteca;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Parametro\FaixasDeDias;
use Prometheus\Biblioteca\Parametro\InteirosPorCodigo;
use Prometheus\Biblioteca\Parametro\NumeroLimitado;
use Prometheus\Biblioteca\Parametro\UrlHttps;

/**
 * Os leitores dos parâmetros com formato próprio, que a conferência da vigência e quem lê o parâmetro usam.
 */
final class ParametroComFormatoTest extends TestCase
{
    #[Test]
    #[TestDox('RN-70: as faixas de dias se leem em ordem, a última sem limite, com o fator em ponto')]
    public function leFaixas(): void
    {
        self::assertSame(
            [
                ['ateDias' => 60, 'valor' => '1.0'],
                ['ateDias' => 120, 'valor' => '0.8'],
                ['ateDias' => null, 'valor' => '0.4'],
            ],
            FaixasDeDias::doTexto(' 60 = 1.0; 120=0,8 ; 0.4; ')
        );
        self::assertSame([['ateDias' => null, 'valor' => '1']], FaixasDeDias::doTexto('1'));
    }

    /**
     * @return  array<string, array{string}>
     */
    public static function faixasRecusadas(): array
    {
        return [
            'vazio'                => [''],
            'última com limite'    => ['60=1.0'],
            'faixa sem fator'      => ['60; 0.4'],
            'dias repetidos'       => ['60=1; 60=0.5; 0.4'],
            'dias zero'            => ['0=1; 0.4'],
            'dias com seis dígitos' => ['100000=1; 0.4'],
            'fator com 4 casas'    => ['60=0.1234; 0.4'],
            'fator negativo'       => ['60=-1; 0.4'],
        ];
    }

    #[Test]
    #[DataProvider('faixasRecusadas')]
    #[TestDox('RN-70: recusa faixas fora do formato')]
    public function recusaFaixas(string $texto): void
    {
        $this->expectExceptionObject(new \DomainException('faixas'));

        FaixasDeDias::doTexto($texto);
    }

    #[Test]
    #[TestDox('RN-70: os inteiros por código se leem como mapa do código ao inteiro')]
    public function leInteirosPorCodigo(): void
    {
        self::assertSame(
            ['baixa' => 0, 'media' => 1, 'alta_2' => 99],
            InteirosPorCodigo::doTexto('baixa=0;media = 1; alta_2=99;')
        );
    }

    #[Test]
    #[TestDox('RN-70: recusa inteiros por código com código repetido ou fora do formato')]
    public function recusaInteirosPorCodigo(): void
    {
        foreach (['', 'a=1; a=2', 'a-b=1', 'a=1.5', str_repeat('a', 21) . '=1'] as $texto) {
            try {
                InteirosPorCodigo::doTexto($texto);
                self::fail('aceitou ' . $texto);
            } catch (\DomainException $e) {
                self::assertSame('por_codigo', $e->getMessage());
            }
        }
    }

    #[Test]
    #[TestDox('RD-16: o endereço https se lê aparado e sem a barra final')]
    public function leUrl(): void
    {
        self::assertSame('HTTPS://olinda.bcb.gov.br/olinda', UrlHttps::doTexto(' HTTPS://olinda.bcb.gov.br/olinda/ '));
        self::assertSame('https://localhost:8443', UrlHttps::doTexto('https://localhost:8443'));
    }

    /**
     * @return  array<string, array{string}>
     */
    public static function urlsRecusadas(): array
    {
        return [
            'http'             => ['http://exemplo.invalid'],
            'sem host'         => ['https://'],
            'IPv4'             => ['https://127.0.0.1'],
            'IPv6'             => ['https://[::1]/'],
            'usuário'          => ['https://eu@exemplo.invalid'],
            'espaço'           => ['https://exemplo .invalid'],
            'fragmento'        => ['https://exemplo.invalid/#x'],
            'host com hífen'   => ['https://-exemplo.invalid'],
            'mal formada'      => ['https:///x'],
        ];
    }

    #[Test]
    #[DataProvider('urlsRecusadas')]
    #[TestDox('RD-16: recusa endereço que não é https com nome de host')]
    public function recusaUrl(string $texto): void
    {
        $this->expectExceptionObject(new \DomainException('url_https'));

        UrlHttps::doTexto($texto);
    }

    #[Test]
    #[TestDox('RN-70: o número com limites vai de 0 a 99999.999, com até três casas e ponto')]
    public function numeroLimitado(): void
    {
        self::assertSame('12.5', NumeroLimitado::doTexto(' 12.5 '));

        foreach (['', '-1', '123456', '1.2345', '1,5', '1e3'] as $texto) {
            try {
                NumeroLimitado::doTexto($texto);
                self::fail('aceitou ' . $texto);
            } catch (\DomainException $e) {
                self::assertSame('limitado', $e->getMessage());
            }
        }
    }
}
