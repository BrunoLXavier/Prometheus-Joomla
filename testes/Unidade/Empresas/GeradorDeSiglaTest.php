<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Empresas;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Empresas\Administrator\Dominio\EmpresaRecusada;
use Prometheus\Component\Empresas\Administrator\Dominio\GeradorDeSigla;

/**
 * A sigla da raiz pelas iniciais da razão social (RF-ORG-006, regra em "Escolhas do agente" da especificação).
 */
final class GeradorDeSiglaTest extends TestCase
{
    /**
     * @return  array<string, array{string, string}>
     */
    public static function razoes(): array
    {
        return [
            'iniciais'                      => ['Alfa Beta Comércio', 'ABC'],
            'sem conectivos nem tipo'       => ['Indústria de Peças do Sul Ltda', 'IPS'],
            'S.A. com pontos'               => ['Gama Delta S.A.', 'GD'],
            'S/A com barra'                 => ['Gama Delta S/A', 'GD'],
            'até quatro iniciais'           => ['Alfa Beta Gama Delta Épsilon', 'ABGD'],
            'acentos e cedilha'             => ['Ômega Ética Çaju', 'OEC'],
            'uma palavra: três letras'      => ['Exemplar', 'EXE'],
            'número no começo sai'          => ['3D Impressão Rápida', 'DIR'],
            'número na palavra única'       => ['123 Logística', 'LOG'],
        ];
    }

    #[Test]
    #[DataProvider('razoes')]
    #[TestDox('RF-ORG-006: gera a sigla pelas iniciais da razão social, sem conectivos, acentos nem tipo de sociedade')]
    public function base(string $razao, string $sigla): void
    {
        self::assertSame($sigla, GeradorDeSigla::base($razao));
    }

    #[Test]
    #[TestDox('RF-ORG-006: razão social só de algarismos usa o começo da primeira palavra')]
    public function comecoDaPrimeiraPalavra(): void
    {
        self::assertSame('1234', GeradorDeSigla::base('12345 Ltda'));
    }

    #[Test]
    #[TestDox('RF-ORG-006: sem duas letras ou algarismos aproveitáveis, recusa por falta de sigla')]
    public function semSigla(): void
    {
        try {
            GeradorDeSigla::base('X Ltda.');
            self::fail('Gerou sigla de uma letra');
        } catch (EmpresaRecusada $e) {
            self::assertSame(EmpresaRecusada::SEM_SIGLA, $e->codigo);
        }
    }

    #[Test]
    #[TestDox('RF-ORG-006: sigla repetida ganha algarismo, do 2 ao 99')]
    public function candidatas(): void
    {
        $candidatas = iterator_to_array(GeradorDeSigla::candidatas('Alfa Beta Comércio'), false);

        self::assertCount(99, $candidatas);
        self::assertSame(['ABC', 'ABC2', 'ABC3'], \array_slice($candidatas, 0, 3));
        self::assertSame('ABC99', end($candidatas));
    }
}
