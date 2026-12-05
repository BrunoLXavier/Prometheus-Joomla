<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Empresas;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Empresas\Administrator\Dominio\ContratoRecusado;
use Prometheus\Component\Empresas\Administrator\Dominio\DataDoContrato;
use Prometheus\Component\Empresas\Administrator\Dominio\EmpresaNova;

/**
 * Empresa nova (RN-25) e a data do contrato anterior (RF-ORG-004), no fuso de Brasília.
 */
final class EmpresaNovaEDataTest extends TestCase
{
    private const FUSO = 'America/Sao_Paulo';

    #[Test]
    #[TestDox('RN-25: sem contrato no período nem prospecção aceita, a empresa é nova')]
    public function semContratoNoPeriodo(): void
    {
        $inicio = self::dia('2023-12-05');
        $nova   = EmpresaNova::calcular([self::dia('2023-12-04')], 0, $inicio, 3);

        self::assertTrue($nova->nova);
        self::assertNull($nova->contratoMaisRecente);
        self::assertSame(3, $nova->anos);
    }

    #[Test]
    #[TestDox('RN-25: contrato no período, inclusive no primeiro dia, tira a empresa nova e mostra o mais recente')]
    public function contratoNoPeriodo(): void
    {
        $inicio = self::dia('2023-12-05');
        $datas  = [self::dia('2023-12-05'), self::dia('2025-01-10'), self::dia('2020-01-01')];
        $nova   = EmpresaNova::calcular($datas, 0, $inicio, 3);

        self::assertFalse($nova->nova);
        self::assertEquals(self::dia('2025-01-10'), $nova->contratoMaisRecente);
    }

    #[Test]
    #[TestDox('RN-25: prospecção aceita no período tira a empresa nova, mesmo sem contrato')]
    public function prospeccaoAceita(): void
    {
        $nova = EmpresaNova::calcular([], 1, self::dia('2023-12-05'), 3);

        self::assertFalse($nova->nova);
        self::assertSame(1, $nova->prospeccoesAceitas);
    }

    #[Test]
    #[TestDox('RN-25: o período começa cliente.anos_cliente_novo anos antes de hoje; anos negativos contam como zero')]
    public function inicioDoPeriodo(): void
    {
        self::assertEquals(self::dia('2023-12-05'), EmpresaNova::inicioDoPeriodo(self::dia('2026-12-05'), 3));
        self::assertEquals(self::dia('2026-12-05'), EmpresaNova::inicioDoPeriodo(self::dia('2026-12-05'), -1));
    }

    #[Test]
    #[TestDox('RF-ORG-004: a data do contrato é o dia, no fuso de Brasília; a hora digitada não conta')]
    public function dataDoContrato(): void
    {
        $agora = new \DateTimeImmutable('2026-12-05 12:00:00', new \DateTimeZone('UTC'));

        self::assertEquals(self::dia('2026-12-05'), DataDoContrato::de('2026-12-05', $agora)->dia);
        self::assertEquals(self::dia('2026-01-31'), DataDoContrato::de(' 2026-01-31 23:59 ', $agora)->dia);
        self::assertSame(self::FUSO, DataDoContrato::de('2026-01-31T10:00:00', $agora)->dia->getTimezone()->getName());
    }

    #[Test]
    #[TestDox('RF-ORG-004: hoje é o dia de Brasília: às 01h UTC ainda é o dia anterior, e o dia seguinte é futuro')]
    public function hojeEmBrasilia(): void
    {
        $agora = new \DateTimeImmutable('2026-12-06 01:00:00', new \DateTimeZone('UTC'));

        self::assertEquals(self::dia('2026-12-05'), DataDoContrato::hoje($agora));
        self::assertSame(ContratoRecusado::DATA_FUTURA, self::recusa('2026-12-06', $agora));
    }

    /**
     * @return  array<string, array{string}>
     */
    public static function datasInvalidas(): array
    {
        return [
            'dia inexistente' => ['2026-02-30'],
            'formato local'   => ['05/12/2026'],
            'vazia'           => [''],
            'só o ano'        => ['2026'],
        ];
    }

    #[Test]
    #[DataProvider('datasInvalidas')]
    #[TestDox('RF-ORG-004: recusa a data que não é um dia do calendário')]
    public function dataInvalida(string $data): void
    {
        self::assertSame(ContratoRecusado::DATA_INVALIDA, self::recusa($data, new \DateTimeImmutable('2026-12-05')));
    }

    private static function recusa(string $data, \DateTimeImmutable $agora): ?string
    {
        try {
            DataDoContrato::de($data, $agora);
        } catch (ContratoRecusado $e) {
            return $e->codigo;
        }

        return null;
    }

    private static function dia(string $dia): \DateTimeImmutable
    {
        return new \DateTimeImmutable($dia, new \DateTimeZone(self::FUSO));
    }
}
