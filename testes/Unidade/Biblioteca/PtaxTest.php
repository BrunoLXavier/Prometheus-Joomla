<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Biblioteca;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Cotacao\CotacaoExternaFalhou;
use Prometheus\Biblioteca\Cotacao\UltimoFechamentoDaPtax;

/**
 * A leitura dos boletins da PTAX (RD-16, RD-17). O pedido HTTP e a tela ficam no adaptador do Joomla, coberto pela
 * integração e pela conferência.
 */
final class PtaxTest extends TestCase
{
    #[Test]
    #[TestDox('RD-16: vale o boletim de fechamento mais recente; abertura e intermediário não valem')]
    public function ultimoFechamento(): void
    {
        $boletins = [
            ['tipoBoletim' => 'Fechamento PTAX', 'dataHoraCotacao' => '2026-12-09 13:05', 'cotacaoVenda' => '5.4321'],
            ['tipoBoletim' => 'Fechamento', 'dataHoraCotacao' => '2026-12-10 13:04:00.000', 'cotacaoVenda' => '5.5'],
            ['tipoBoletim' => 'Intermediário', 'dataHoraCotacao' => '2026-12-11 11:00:00', 'cotacaoVenda' => '9.9'],
            ['tipoBoletim' => 'Abertura', 'dataHoraCotacao' => 'ilegível', 'cotacaoVenda' => 'x'],
            'não é boletim',
            ['tipoBoletim' => 7],
        ];

        self::assertSame(['valor' => '5.5', 'data' => '2026-12-10'], UltimoFechamentoDaPtax::de($boletins));
    }

    #[Test]
    #[TestDox('RD-16: sem boletim de fechamento, não há cotação (e a cotação continua digitável)')]
    public function semFechamento(): void
    {
        self::assertNull(UltimoFechamentoDaPtax::de([]));
        self::assertNull(UltimoFechamentoDaPtax::de([['tipoBoletim' => 'Abertura', 'cotacaoVenda' => '5.1']]));
    }

    /**
     * @return  array<string, array{array<string, mixed>, string}>
     */
    public static function fechamentosIlegiveis(): array
    {
        $boletim = ['tipoBoletim' => 'Fechamento', 'dataHoraCotacao' => '2026-12-10 13:04', 'cotacaoVenda' => '5.5'];

        return [
            'sem data'            => [['dataHoraCotacao' => null] + $boletim, 'dataHoraCotacao ilegível'],
            'data sem dia'        => [['dataHoraCotacao' => '10/12/2026'] + $boletim, 'dataHoraCotacao ilegível'],
            'venda em número'     => [['cotacaoVenda' => 5.5] + $boletim, 'cotacaoVenda ilegível'],
            'venda com vírgula'   => [['cotacaoVenda' => '5,5'] + $boletim, 'cotacaoVenda ilegível'],
            'venda zero'          => [['cotacaoVenda' => '0.0000'] + $boletim, 'cotacaoVenda ilegível'],
            'venda negativa'      => [['cotacaoVenda' => '-5.5'] + $boletim, 'cotacaoVenda ilegível'],
            'venda com 9 casas'   => [['cotacaoVenda' => '5.123456789'] + $boletim, 'cotacaoVenda ilegível'],
        ];
    }

    /**
     * @param  array<string, mixed>  $boletim
     */
    #[Test]
    #[DataProvider('fechamentosIlegiveis')]
    #[TestDox('RD-16: boletim de fechamento sem data ou sem venda legível é resposta inválida, não "sem boletim"')]
    public function fechamentoIlegivel(array $boletim, string $detalhe): void
    {
        try {
            UltimoFechamentoDaPtax::de([$boletim]);
            self::fail('aceitou o boletim');
        } catch (CotacaoExternaFalhou $e) {
            self::assertSame(CotacaoExternaFalhou::RESPOSTA_INVALIDA, $e->motivo);
            self::assertSame('resposta_invalida: ' . $detalhe, $e->getMessage());
        }
    }

    #[Test]
    #[TestDox('RD-16: a falha da fonte leva o motivo, que a tela traduz, e o detalhe só na mensagem do log')]
    public function falhaDaFonte(): void
    {
        $anterior = new \RuntimeException('timed out');
        $falha    = new CotacaoExternaFalhou(CotacaoExternaFalhou::TEMPO_ESGOTADO, '', $anterior);

        self::assertSame('tempo_esgotado', $falha->motivo);
        self::assertSame('tempo_esgotado', $falha->getMessage());
        self::assertSame($anterior, $falha->getPrevious());
    }
}
