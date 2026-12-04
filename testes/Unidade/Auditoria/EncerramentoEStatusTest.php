<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Auditoria;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\HistoricoNaoGravado;
use Prometheus\Biblioteca\Auditoria\MudancaDeStatus;
use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Biblioteca\Valor\MotivoVazio;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\EncerrarBloqueio;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\PedidoDeEncerramento;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\RegistrarMudancaDeStatus;
use Prometheus\Component\Auditoria\Administrator\Dominio\BloqueioJaEncerrado;
use Prometheus\Testes\Unidade\Dubles\AuditoriaEmMemoria;
use Prometheus\Testes\Unidade\Dubles\BloqueioEmMemoria;
use Prometheus\Testes\Unidade\Dubles\HistoricoEmMemoria;
use Prometheus\Testes\Unidade\Dubles\TransacaoEmMemoria;

final class EncerramentoEStatusTest extends TestCase
{
    private const CONTEXTO = 'com_prometheus_configuracao.valor';

    private const ADMIN = 42;

    private BloqueioEmMemoria $bloqueio;

    private AuditoriaEmMemoria $auditoria;

    private TransacaoEmMemoria $transacao;

    protected function setUp(): void
    {
        $this->bloqueio  = new BloqueioEmMemoria();
        $this->auditoria = new AuditoriaEmMemoria();
        $this->transacao = new TransacaoEmMemoria();
    }

    #[Test]
    #[TestDox('RF-BAS-006: o Administrador encerra o bloqueio com motivo e o encerramento entra na trilha')]
    public function encerraEAudita(): void
    {
        $desde = new \DateTimeImmutable('2026-12-04 11:00:00');
        $this->bloqueio->abrir(self::CONTEXTO, 3, new Posse(7, $desde, null));

        $this->encerrar()->executar(new PedidoDeEncerramento(self::CONTEXTO, 3, self::ADMIN, 'saiu sem gravar'));

        self::assertNull($this->bloqueio->de(self::CONTEXTO, 3));
        $evento = $this->auditoria->unico();
        self::assertSame(AcaoAuditada::ENCERRAMENTO_DE_BLOQUEIO, $evento->acao);
        self::assertSame(self::ADMIN, $evento->usuarioId);
        self::assertSame('saiu sem gravar', $evento->motivo());
        self::assertSame(
            ['em_edicao_por' => 7, 'desde' => '2026-12-04 11:00:00', 'ultimo_sinal' => null],
            $evento->antes()
        );
    }

    #[Test]
    #[TestDox('RF-BAS-006: encerrar exige motivo')]
    public function exigeMotivo(): void
    {
        $this->bloqueio->abrir(self::CONTEXTO, 3, new Posse(7, null, null));

        $this->expectException(MotivoVazio::class);

        $this->encerrar()->executar(new PedidoDeEncerramento(self::CONTEXTO, 3, self::ADMIN, ''));
    }

    #[Test]
    #[TestDox('RF-BAS-006: bloqueio que já terminou não se encerra de novo nem entra na trilha')]
    public function bloqueioJaEncerrado(): void
    {
        $this->expectException(BloqueioJaEncerrado::class);

        try {
            $this->encerrar()->executar(new PedidoDeEncerramento(self::CONTEXTO, 3, self::ADMIN, 'teste'));
        } finally {
            self::assertSame([], $this->auditoria->eventos);
        }
    }

    #[Test]
    #[TestDox('RF-BAS-006: se a posse mudou entre a leitura e o encerramento, recusa e não audita')]
    public function posseQueMudou(): void
    {
        $this->bloqueio->abrir(self::CONTEXTO, 3, new Posse(7, null, null));
        $outroBloqueio = new BloqueioEmMemoria();
        $outroBloqueio->abrir(self::CONTEXTO, 3, new Posse(8, null, null));
        $caso = new EncerrarBloqueio($this->bloqueio, $outroBloqueio, $this->auditoria, $this->transacao);

        $this->expectException(BloqueioJaEncerrado::class);

        try {
            $caso->executar(new PedidoDeEncerramento(self::CONTEXTO, 3, self::ADMIN, 'teste'));
        } finally {
            self::assertSame([], $this->auditoria->eventos);
            self::assertSame(1, $this->transacao->desfeitas);
        }
    }

    #[Test]
    #[TestDox('RN-73: a mudança de status grava o histórico e a trilha na mesma transação')]
    public function registraOStatus(): void
    {
        $historico = new HistoricoEmMemoria();
        $mudanca   = (new MudancaDeStatus(self::CONTEXTO, 3, 9, 7))->entre(1, 2);

        (new RegistrarMudancaDeStatus($historico, $this->auditoria, $this->transacao))->executar($mudanca);

        self::assertSame([$mudanca], $historico->mudancas);
        $evento = $this->auditoria->unico();
        self::assertSame(AcaoAuditada::MUDANCA_DE_STATUS, $evento->acao);
        self::assertSame(['estagio_id' => 1], $evento->antes());
        self::assertSame(['estagio_id' => 2, 'transicao_id' => 9], $evento->depois());
        self::assertSame(1, $this->transacao->confirmadas);
    }

    #[Test]
    #[TestDox('RN-73: se a trilha falha depois do histórico de status, o histórico se desfaz com ela')]
    public function trilhaQueFalhaDesfazOHistorico(): void
    {
        $historico = new HistoricoEmMemoria();
        $this->transacao->participar($historico);
        $this->auditoria->falhar = true;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('auditoria fora do ar');

        try {
            (new RegistrarMudancaDeStatus($historico, $this->auditoria, $this->transacao))
                ->executar((new MudancaDeStatus(self::CONTEXTO, 3, 9, 7))->entre(1, 2));
        } finally {
            self::assertSame([], $historico->mudancas);
            self::assertSame(1, $this->transacao->desfeitas);
        }
    }

    #[Test]
    #[TestDox('RN-73: se o histórico de status falha, nada entra na trilha e a transação se desfaz')]
    public function historicoQueFalha(): void
    {
        $historico         = new HistoricoEmMemoria();
        $historico->falhar = true;
        $this->transacao->participar($historico);

        $this->expectException(HistoricoNaoGravado::class);

        try {
            (new RegistrarMudancaDeStatus($historico, $this->auditoria, $this->transacao))
                ->executar((new MudancaDeStatus(self::CONTEXTO, 3, 9, 7))->entre(1, 2));
        } finally {
            self::assertSame([], $this->auditoria->eventos);
            self::assertSame([], $historico->mudancas);
            self::assertSame(1, $this->transacao->desfeitas);
        }
    }

    private function encerrar(): EncerrarBloqueio
    {
        return new EncerrarBloqueio($this->bloqueio, $this->bloqueio, $this->auditoria, $this->transacao);
    }
}
