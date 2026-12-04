<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Biblioteca;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Inativacao\ComandoComMotivo;
use Prometheus\Biblioteca\Inativacao\InativacaoRecusada;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Valor\MotivoVazio;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Testes\Unidade\Dubles\Portas;
use Prometheus\Testes\Unidade\Dubles\RepositorioEmMemoria;

final class InativacaoTest extends TestCase
{
    private const ADMIN = 42;

    private Portas $portas;

    private RepositorioEmMemoria $repositorio;

    protected function setUp(): void
    {
        $this->portas      = new Portas('com_prometheus_configuracao.valor');
        $this->repositorio = new RepositorioEmMemoria();
        $this->repositorio->guardar(3, Situacao::Ativo);
        $this->portas->abrir(3, self::ADMIN);
        $this->portas->transacao->participar($this->repositorio);
    }

    #[Test]
    #[TestDox('RF-BAS-001: inativa com motivo, sem apagar, e a auditoria guarda antes, depois e o motivo')]
    public function inativaEAudita(): void
    {
        $this->inativar()->executar(new ComandoComMotivo(3, self::ADMIN, ' teste '));

        self::assertSame(Situacao::Inativo, $this->repositorio->situacao(3));
        self::assertSame('teste', $this->repositorio->motivos[3]);
        $evento = $this->portas->auditoria->unico();
        self::assertSame(AcaoAuditada::INATIVACAO, $evento->acao);
        self::assertSame(self::ADMIN, $evento->usuarioId);
        self::assertSame(['situacao' => 'ativo'], $evento->antes());
        self::assertSame(['situacao' => 'inativo'], $evento->depois());
        self::assertSame('teste', $evento->motivo());
        self::assertSame(1, $this->portas->transacao->confirmadas);
    }

    #[Test]
    #[TestDox('RF-BAS-001: reativa com motivo e audita a reativação')]
    public function reativaEAudita(): void
    {
        $this->repositorio->guardar(3, Situacao::Inativo);

        $this->reativar()->executar(new ComandoComMotivo(3, self::ADMIN, 'volta'));

        self::assertSame(Situacao::Ativo, $this->repositorio->situacao(3));
        self::assertSame(AcaoAuditada::REATIVACAO, $this->portas->auditoria->unico()->acao);
    }

    #[Test]
    #[TestDox('RF-BAS-001: recusa inativar sem motivo')]
    public function recusaSemMotivo(): void
    {
        $this->expectException(MotivoVazio::class);

        try {
            $this->inativar()->executar(new ComandoComMotivo(3, self::ADMIN, '  '));
        } finally {
            $this->assertNadaMudou();
        }
    }

    #[Test]
    #[TestDox('RF-BAS-007: recusa inativar sem o bloqueio de edição de quem escreve')]
    public function recusaSemBloqueio(): void
    {
        $this->expectException(SemBloqueio::class);

        try {
            $this->inativar()->executar(new ComandoComMotivo(3, 99, 'teste'));
        } finally {
            $this->assertNadaMudou();
        }
    }

    #[Test]
    #[TestDox('RD-19: recusa inativar valor protegido, com o motivo')]
    public function recusaProtegido(): void
    {
        $this->repositorio->guardar(3, Situacao::Ativo, true);

        $this->expectExceptionObject(new InativacaoRecusada(InativacaoRecusada::PROTEGIDO));

        try {
            $this->inativar()->executar(new ComandoComMotivo(3, self::ADMIN, 'teste'));
        } finally {
            $this->assertNadaMudou();
        }
    }

    #[Test]
    #[TestDox('RD-10: recusa inativar o que já está inativo e reativar o que já está ativo')]
    public function recusaSituacaoQueNaoMuda(): void
    {
        try {
            $this->reativar()->executar(new ComandoComMotivo(3, self::ADMIN, 'x'));
            self::fail('Reativou o ativo');
        } catch (InativacaoRecusada $e) {
            self::assertSame(InativacaoRecusada::ESTA_ATIVO, $e->codigo);
        }

        $this->repositorio->guardar(3, Situacao::Inativo);
        $this->expectExceptionObject(new InativacaoRecusada(InativacaoRecusada::ESTA_INATIVO));

        $this->inativar()->executar(new ComandoComMotivo(3, self::ADMIN, 'x'));
    }

    #[Test]
    #[TestDox('RD-10: recusa inativar registro que não existe')]
    public function recusaInexistente(): void
    {
        $this->expectException(RegistroInexistente::class);

        $this->inativar()->executar(new ComandoComMotivo(8, self::ADMIN, 'teste'));
    }

    #[Test]
    #[TestDox('RS-08: se a auditoria falha, a inativação é desfeita com ela')]
    public function auditoriaQueFalhaDesfaz(): void
    {
        $this->portas->auditoria->falhar = true;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('auditoria fora do ar');

        try {
            $this->inativar()->executar(new ComandoComMotivo(3, self::ADMIN, 'teste'));
        } finally {
            self::assertSame(1, $this->portas->transacao->desfeitas);
            self::assertSame(0, $this->portas->transacao->confirmadas);
            self::assertSame(Situacao::Ativo, $this->repositorio->situacao(3));
            self::assertArrayNotHasKey(3, $this->repositorio->motivos);
        }
    }

    #[Test]
    #[TestDox('RF-BAS-007: as portas comuns exigem o contexto do bloqueio e da auditoria')]
    public function portasSemContexto(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PortasComuns($this->portas->bloqueio, $this->portas->auditoria, $this->portas->transacao, '');
    }

    private function inativar(): Inativar
    {
        return new Inativar($this->repositorio, $this->portas->comuns);
    }

    private function reativar(): Reativar
    {
        return new Reativar($this->repositorio, $this->portas->comuns);
    }

    private function assertNadaMudou(): void
    {
        self::assertSame(Situacao::Ativo, $this->repositorio->situacao(3));
        self::assertSame([], $this->portas->auditoria->eventos);
    }
}
