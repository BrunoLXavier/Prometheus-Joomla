<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Colaboradores;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\DesignarNaFila;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\PortasDasFilas;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\ReservaDasFilas;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ChaveDaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;
use Prometheus\Component\Colaboradores\Administrator\Dominio\PosicaoNaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\TipoDeFila;
use Prometheus\Testes\Unidade\Dubles\AuditoriaEmMemoria;
use Prometheus\Testes\Unidade\Dubles\BloqueioEmMemoria;
use Prometheus\Testes\Unidade\Dubles\FilasEmMemoria;
use Prometheus\Testes\Unidade\Dubles\RelogioParado;
use Prometheus\Testes\Unidade\Dubles\TransacaoEmMemoria;

/**
 * A designação na fila da área (RF-DEL-005, RN-37): o designado vai ao fim, com a data, sem o ajuste manual, e a
 * mudança se audita na transação de quem designa.
 */
final class DesignarNaFilaTest extends TestCase
{
    private FilasEmMemoria $filas;

    private AuditoriaEmMemoria $auditoria;

    private TransacaoEmMemoria $transacao;

    private ChaveDaFila $chave;

    protected function setUp(): void
    {
        $this->filas     = new FilasEmMemoria();
        $this->auditoria = new AuditoriaEmMemoria();
        $this->transacao = new TransacaoEmMemoria();
        $this->chave     = new ChaveDaFila('scf', TipoDeFila::Conducao);
        $this->transacao->participar($this->filas);
        $ontem = new \DateTimeImmutable('2026-12-04 09:00');
        $this->filas->criar($this->chave, [
            new PosicaoNaFila(1, new \DateTimeImmutable('2026-12-01 08:00'), $ontem, true),
            new PosicaoNaFila(2, new \DateTimeImmutable('2026-12-01 09:00')),
        ]);
    }

    #[Test]
    #[TestDox('RN-37: o designado vai ao fim da fila, com a data da designação e sem o ajuste manual, e se audita')]
    public function designaEAudita(): void
    {
        $this->designar()->executar(1, $this->chave, 42);

        $fila = $this->filas->existente($this->chave);
        self::assertNotNull($fila);
        self::assertSame([2, 1], $fila->membros());
        $designado = $fila->posicoes[1];
        self::assertSame('2026-12-05 12:00', $designado->ultimaDesignacao?->format('Y-m-d H:i'));
        self::assertFalse($designado->ajusteManual);

        $evento = $this->auditoria->unico();
        self::assertSame([AcaoAuditada::ALTERACAO, 42], [$evento->acao, $evento->usuarioId]);
        self::assertSame(
            [
                ['ordem' => '1*,2', 'ultima_designacao' => '2026-12-04 09:00:00'],
                ['ordem' => '2,1', 'ultima_designacao' => '2026-12-05 12:00:00'],
            ],
            [$evento->antes(), $evento->depois()]
        );
        self::assertSame(1, $this->transacao->confirmadas);
    }

    #[Test]
    #[TestDox('RN-37: fila que não existe ou colaborador fora dela é recusado, sem gravar nem auditar')]
    public function recusas(): void
    {
        $casos = [
            FilaRecusada::FILA_INEXISTENTE => [1, new ChaveDaFila('iac', TipoDeFila::Conducao)],
            FilaRecusada::ORDEM_INVALIDA   => [9, $this->chave],
        ];

        foreach ($casos as $codigo => [$colaborador, $chave]) {
            try {
                $this->designar()->executar($colaborador, $chave, 42);
                self::fail('Designou: ' . $codigo);
            } catch (FilaRecusada $e) {
                self::assertSame($codigo, $e->codigo);
            }
        }

        self::assertSame(0, $this->filas->gravacoes);
        self::assertSame([], $this->auditoria->eventos);
    }

    private function designar(): DesignarNaFila
    {
        $portas = new PortasDasFilas(
            $this->filas,
            new ReservaDasFilas(new BloqueioEmMemoria(), 'com_prometheus_colaboradores.fila', null),
            $this->auditoria,
            new RelogioParado('2026-12-05 12:00')
        );

        return new DesignarNaFila($portas, $this->transacao);
    }
}
