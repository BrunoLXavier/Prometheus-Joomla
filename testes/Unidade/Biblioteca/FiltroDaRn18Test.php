<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Biblioteca;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\FiltroDaEmpresa\FiltroDaRn18;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;

final class FiltroDaRn18Test extends TestCase
{
    #[Test]
    #[TestDox('RN-18: tira HH, Risco de P&D e custo por natureza do que sai à empresa e mantém o resto')]
    public function tiraOsCamposProibidos(): void
    {
        $dados = ['titulo' => 'Projeto', 'hh' => 120, 'risco_pd' => 'alto', 'custo_por_natureza' => [1], 'prazo' => 6];

        self::assertSame(['titulo' => 'Projeto', 'prazo' => 6], (new FiltroDaRn18())->filtrar($dados));
    }

    #[Test]
    #[TestDox('RN-18: o filtro não depende de maiúsculas na chave')]
    public function ignoraMaiusculas(): void
    {
        $filtrado = (new FiltroDaRn18())->filtrar(['HH' => 1, 'Risco_PD' => 2, 'titulo' => 'P']);

        self::assertSame(['titulo' => 'P'], $filtrado);
    }

    #[Test]
    #[TestDox('RN-18: o filtro desce em listas, objetos simples e objetos serializáveis em JSON')]
    public function filtraEmProfundidade(): void
    {
        $etapa         = new \stdClass();
        $etapa->nome   = 'Etapa 1';
        $etapa->hh     = 40;
        $serializavel  = new class implements \JsonSerializable {
            /** @return array<string, mixed> */
            public function jsonSerialize(): array
            {
                return ['valor' => 10, 'custo_por_natureza' => ['pessoal' => 5]];
            }
        };

        $filtrado = (new FiltroDaRn18())->filtrar([
            'etapas'    => [['nome' => 'A', 'hh' => 1], $etapa],
            'orcamento' => $serializavel,
        ]);

        self::assertSame([['nome' => 'A']], [$filtrado['etapas'][0]]);
        self::assertEquals((object) ['nome' => 'Etapa 1'], $filtrado['etapas'][1]);
        self::assertSame(['valor' => 10], $filtrado['orcamento']);
    }

    #[Test]
    #[TestDox('RN-18: cada componente acrescenta as chaves próprias que não saem à empresa')]
    public function chavesDoComponente(): void
    {
        $filtro = new FiltroDaRn18(['Margem_Interna']);

        self::assertSame(['titulo' => 'P'], $filtro->filtrar(['titulo' => 'P', 'margem_interna' => 3, 'hh' => 1]));
    }

    #[Test]
    #[TestDox('RN-18: recusa objeto que o filtro não sabe abrir, em vez de deixá-lo passar')]
    public function recusaObjetoDesconhecido(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new FiltroDaRn18())->filtrar(['data' => new \DateTimeImmutable()]);
    }

    #[Test]
    #[TestDox('RD-06: o relógio do sistema dá a hora em UTC')]
    public function relogioEmUtc(): void
    {
        $antes = new \DateTimeImmutable();
        $agora = (new RelogioDoSistema())->agora();

        self::assertSame('UTC', $agora->getTimezone()->getName());
        self::assertGreaterThanOrEqual($antes->getTimestamp(), $agora->getTimestamp());
    }
}
