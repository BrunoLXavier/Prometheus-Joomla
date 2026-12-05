<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Colaboradores;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\OrdemComoTexto;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ChaveDaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\Fila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;
use Prometheus\Component\Colaboradores\Administrator\Dominio\OrdemMinima;
use Prometheus\Component\Colaboradores\Administrator\Dominio\PosicaoNaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\TipoDeFila;

/**
 * A fila de condução ou de execução de uma área (RN-37, decisões 3A, 4A e 9C).
 */
final class FilaTest extends TestCase
{
    #[Test]
    #[TestDox('RN-37: quem entra vai para o fim da fila; quem já está não entra de novo')]
    public function entraNoFim(): void
    {
        $fila = self::fila([1, 2])->comEntrada(3, self::hora(9));

        self::assertSame([1, 2, 3], $fila->membros());
        self::assertSame(3, $fila->posicaoDe(3));
        self::assertSame($fila, $fila->comEntrada(2, self::hora(10)));
    }

    #[Test]
    #[TestDox('RN-37: quem sai deixa as posições recompactadas')]
    public function saiERecompacta(): void
    {
        $fila = self::fila([1, 2, 3])->semSaida(2);

        self::assertSame([1, 3], $fila->membros());
        self::assertSame(2, $fila->posicaoDe(3));
        self::assertNull($fila->posicaoDe(2));
    }

    #[Test]
    #[TestDox('RN-37: o designado vai para o fim, com a data da designação e sem o ajuste manual')]
    public function designadoVaiParaOFim(): void
    {
        $fila = self::fila([1, 2, 3], [1])->designado(1, self::hora(12));
        $fim  = $fila->posicoes[2];

        self::assertSame([2, 3, 1], $fila->membros());
        self::assertEquals(self::hora(12), $fim->ultimaDesignacao);
        self::assertFalse($fim->ajusteManual);
        self::assertSame([2, 3, 1], $fila->automatica());

        $this->expectExceptionObject(new FilaRecusada(FilaRecusada::ORDEM_INVALIDA));
        $fila->designado(9, self::hora(13));
    }

    #[Test]
    #[TestDox('RN-37: a ordem automática segue a última designação ou a entrada; no empate, a posição atual')]
    public function ordemAutomatica(): void
    {
        $fila = new Fila(1, self::chave(), 0, [
            new PosicaoNaFila(1, self::hora(8), self::hora(11)),
            new PosicaoNaFila(2, self::hora(9)),
            new PosicaoNaFila(3, self::hora(8)),
            new PosicaoNaFila(4, self::hora(9)),
        ]);

        self::assertSame([3, 2, 4, 1], $fila->automatica());
    }

    #[Test]
    #[TestDox('RN-37: reordenar marca com ajuste manual só quem saiu do lugar, o mínimo de pessoas')]
    public function reordenaOMinimo(): void
    {
        $fila = self::fila([1, 2, 3, 4])->reordenada([2, 3, 4, 1], 0);

        self::assertSame([2, 3, 4, 1], $fila->membros());
        self::assertSame('2,3,4,1*', OrdemComoTexto::de($fila));
        self::assertSame([0], OrdemMinima::movidos([3, 0, 1, 2]));
        self::assertSame([], OrdemMinima::movidos([0, 1, 2]));
    }

    #[Test]
    #[TestDox('RN-37, decisão 9C: salvar a ordem igual à automática mantém a automática ou, com fixar, marca todos')]
    public function ordemIgualAAutomatica(): void
    {
        $ajustada = self::fila([1, 2, 3], [2, 3]);

        $mantida = $ajustada->reordenada([1, 2, 3], 0);
        self::assertSame('1,2,3', OrdemComoTexto::de($mantida));
        self::assertFalse($mantida->igual($ajustada));

        $fixada = self::fila([1, 2, 3])->reordenada([1, 2, 3], 0, true);
        self::assertSame('1*,2*,3*', OrdemComoTexto::de($fixada));
        self::assertTrue(self::fila([1, 2, 3])->reordenada([1, 2, 3], 0)->igual(self::fila([1, 2, 3])));
    }

    #[Test]
    #[TestDox('RN-37: reordenar sobre a versão que outra pessoa já mudou é recusado')]
    public function versaoDesatualizada(): void
    {
        $this->expectExceptionObject(new FilaRecusada(FilaRecusada::VERSAO_DESATUALIZADA));

        (new Fila(1, self::chave(), 5, self::fila([1, 2])->posicoes))->reordenada([2, 1], 4);
    }

    /**
     * @return  array<string, array{list<int>}>
     */
    public static function ordensInvalidas(): array
    {
        return [
            'repetido'  => [[1, 1, 2]],
            'faltando'  => [[1, 2]],
            'de fora'   => [[1, 2, 9]],
            'a mais'    => [[1, 2, 3, 9]],
        ];
    }

    /**
     * @param   list<int>  $ordem
     */
    #[Test]
    #[DataProvider('ordensInvalidas')]
    #[TestDox('RN-37: a nova ordem tem de ter exatamente quem está na fila, uma vez cada')]
    public function ordemInvalida(array $ordem): void
    {
        $this->expectExceptionObject(new FilaRecusada(FilaRecusada::ORDEM_INVALIDA));

        self::fila([1, 2, 3])->reordenada($ordem, 0);
    }

    #[Test]
    #[TestDox('RN-37: a fila é de uma área e de um tipo; a posição exige colaborador')]
    public function chaveEPosicao(): void
    {
        self::assertSame('scf.conducao', self::chave()->texto());
        self::assertSame('iac.execucao', (new ChaveDaFila('iac', TipoDeFila::Execucao))->texto());

        $criacoes = [fn () => new ChaveDaFila('', TipoDeFila::Conducao), fn () => new PosicaoNaFila(0, self::hora(8))];

        foreach ($criacoes as $cria) {
            try {
                $cria();
                self::fail('Criou sem o obrigatório');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /**
     * Fila na ordem de entrada: o primeiro entrou às 8h, o segundo às 9h e assim por diante.
     *
     * @param   list<int>  $ids
     * @param   list<int>  $ajustados
     */
    private static function fila(array $ids, array $ajustados = []): Fila
    {
        $posicoes = [];

        foreach ($ids as $i => $id) {
            $posicoes[] = new PosicaoNaFila($id, self::hora(8 + $i), null, \in_array($id, $ajustados, true));
        }

        return new Fila(1, self::chave(), 0, $posicoes);
    }

    private static function chave(): ChaveDaFila
    {
        return new ChaveDaFila('scf', TipoDeFila::Conducao);
    }

    private static function hora(int $hora): \DateTimeImmutable
    {
        return new \DateTimeImmutable(sprintf('2026-12-01 %02d:00:00', $hora), new \DateTimeZone('UTC'));
    }
}
