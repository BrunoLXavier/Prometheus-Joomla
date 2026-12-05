<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Empresas;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Empresas\Administrator\Dominio\Cnpj;
use Prometheus\Component\Empresas\Administrator\Dominio\EmpresaRecusada;

/**
 * CNPJ numérico e alfanumérico (RF-ORG-001, IN RFB 2.229/2024), com números fictícios de dígitos válidos.
 */
final class CnpjTest extends TestCase
{
    /**
     * @return  array<string, array{string, string}>
     */
    public static function digitacoes(): array
    {
        return [
            'só números'                  => ['11222333000181', '11222333000181'],
            'com máscara'                 => ['11.222.333/0001-81', '11222333000181'],
            'colado com espaços'          => ["  11 222 333 / 0001 - 81\t", '11222333000181'],
            'alfanumérico em minúsculas'  => ['12.abc.345/01de-35', '12ABC34501DE35'],
        ];
    }

    #[Test]
    #[DataProvider('digitacoes')]
    #[TestDox('RF-ORG-001: aceita o CNPJ digitado ou colado com máscara, espaços e minúsculas e grava as 14 posições')]
    public function normalizaAntesDeValidar(string $digitado, string $gravado): void
    {
        self::assertSame($gravado, Cnpj::de($digitado)->numero);
    }

    /**
     * @return  array<string, array{string}>
     */
    public static function invalidos(): array
    {
        return [
            'dígito errado'           => ['11.222.333/0001-82'],
            'segundo dígito errado'   => ['11222333000180'],
            'curto'                   => ['1122233300018'],
            'longo'                   => ['112223330001810'],
            'letra no verificador'    => ['12ABC34501DE3A'],
            'todos iguais'            => ['00000000000000'],
            'outro símbolo'           => ['11*222*333/0001-81'],
            'vazio'                   => [''],
        ];
    }

    #[Test]
    #[DataProvider('invalidos')]
    #[TestDox('RF-ORG-001: recusa o CNPJ com dígito verificador errado ou fora do formato')]
    public function recusaInvalido(string $digitado): void
    {
        try {
            Cnpj::de($digitado);
            self::fail('Aceitou ' . $digitado);
        } catch (EmpresaRecusada $e) {
            self::assertSame(EmpresaRecusada::CNPJ_INVALIDO, $e->codigo);
        }

        self::assertNull(Cnpj::talvez($digitado));
    }

    #[Test]
    #[TestDox('RF-ORG-002: a raiz são as 8 primeiras posições e a matriz é a de ordem 0001')]
    public function raizOrdemEMatriz(): void
    {
        $matriz  = Cnpj::de('11.222.333/0001-81');
        $unidade = Cnpj::de('11.222.333/0002-62');

        self::assertSame(['11222333', '0001', true], [$matriz->raiz(), $matriz->ordem(), $matriz->ehMatriz()]);
        self::assertSame(['11222333', '0002', false], [$unidade->raiz(), $unidade->ordem(), $unidade->ehMatriz()]);
    }

    #[Test]
    #[TestDox('RF-ORG-001: exibe o CNPJ e a raiz com a máscara; o que não tem o formato sai como está')]
    public function mascara(): void
    {
        self::assertSame('12.ABC.345/01DE-35', Cnpj::de('12ABC34501DE35')->comMascara());
        self::assertSame('11.222.333', Cnpj::mascararRaiz('11222333'));
        self::assertSame('123', Cnpj::mascararRaiz('123'));
        self::assertSame('abc', Cnpj::mascarar('abc'));
    }

    /**
     * @return  array<string, array{string, string|null}>
     */
    public static function buscas(): array
    {
        return [
            'número com máscara'      => ['11.222.333/0001', '112223330001'],
            'só algarismos'           => [' 112223 ', '112223'],
            'alfanumérico com ponto'  => ['12.abc.345', '12ABC345'],
            'nome de empresa'         => ['Alfa Beta', null],
            'só pontuação'            => ['./-', null],
            'nome com hífen'          => ['Alfa-Beta', null],
        ];
    }

    #[Test]
    #[DataProvider('buscas')]
    #[TestDox('RF-ORG-001: a busca reconhece o CNPJ, inteiro ou em parte, com ou sem máscara, e deixa o texto de nome')]
    public function paraBusca(string $texto, ?string $esperado): void
    {
        self::assertSame($esperado, Cnpj::paraBusca($texto));
    }
}
