<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Biblioteca;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExclusaoRecusada;
use Prometheus\Biblioteca\Inativacao\ComandoComMotivo;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Valor\MotivoVazio;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Testes\Unidade\Dubles\Portas;
use Prometheus\Testes\Unidade\Dubles\RepositorioEmMemoria;
use Prometheus\Testes\Unidade\Dubles\VerificadorFixo;

final class ExclusaoDefinitivaTest extends TestCase
{
    private const ADMIN = 42;

    private Portas $portas;

    private RepositorioEmMemoria $repositorio;

    protected function setUp(): void
    {
        $this->portas      = new Portas('com_prometheus_configuracao.valor');
        $this->repositorio = new RepositorioEmMemoria();
        $this->repositorio->guardar(3, Situacao::Inativo, false, ['codigo' => 'teste', 'rotulo_pt_br' => 'Teste']);
        $this->portas->abrir(3, self::ADMIN);
    }

    #[Test]
    #[TestDox('RF-BAS-002: sem dependência, apaga e audita com os valores de antes e o motivo')]
    public function excluiEAudita(): void
    {
        $this->excluir()->executar(new ComandoComMotivo(3, self::ADMIN, 'criado por engano'));

        self::assertNull($this->repositorio->dados(3));
        $evento = $this->portas->auditoria->unico();
        self::assertSame(AcaoAuditada::EXCLUSAO_DEFINITIVA, $evento->acao);
        self::assertSame(['codigo' => 'teste', 'rotulo_pt_br' => 'Teste'], $evento->antes());
        self::assertSame([], $evento->depois());
        self::assertSame('criado por engano', $evento->motivo());
        self::assertSame(1, $this->portas->transacao->confirmadas);
    }

    #[Test]
    #[TestDox('RF-BAS-002: com valor em uso, recusa e lista o que depende, com o link')]
    public function recusaComDependencias(): void
    {
        $dependencia = new Dependencia('Empresas com este porte', 2, 'index.php?option=com_prometheus_empresas');

        try {
            $this->excluir([$dependencia])->executar(new ComandoComMotivo(3, self::ADMIN, 'teste'));
            self::fail('Excluiu valor em uso');
        } catch (ExclusaoRecusada $e) {
            self::assertSame(ExclusaoRecusada::TEM_DEPENDENCIAS, $e->codigo);
            self::assertSame([$dependencia], $e->dependencias);
        }

        self::assertNotNull($this->repositorio->dados(3));
        self::assertSame([], $this->portas->auditoria->eventos);
    }

    #[Test]
    #[TestDox('RD-19: recusa excluir valor protegido')]
    public function recusaProtegido(): void
    {
        $this->repositorio->guardar(3, Situacao::Ativo, true, ['codigo' => 'brl']);

        $this->expectExceptionObject(new ExclusaoRecusada(ExclusaoRecusada::PROTEGIDO));

        $this->excluir()->executar(new ComandoComMotivo(3, self::ADMIN, 'teste'));
    }

    #[Test]
    #[TestDox('RF-BAS-002: recusa excluir sem motivo, sem o bloqueio ou registro que não existe')]
    public function recusaPedidoIncompleto(): void
    {
        $casos = [
            MotivoVazio::class         => new ComandoComMotivo(3, self::ADMIN, ''),
            SemBloqueio::class         => new ComandoComMotivo(3, 99, 'teste'),
            RegistroInexistente::class => new ComandoComMotivo(8, self::ADMIN, 'teste'),
        ];

        foreach ($casos as $esperada => $comando) {
            try {
                $this->excluir()->executar($comando);
                self::fail('Excluiu sem ' . $esperada);
            } catch (\DomainException $e) {
                self::assertInstanceOf($esperada, $e);
            }
        }

        self::assertNotNull($this->repositorio->dados(3));
    }

    #[Test]
    #[TestDox('RF-BAS-002: recusa dependência sem descrição ou sem quantidade')]
    public function recusaDependenciaVazia(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Dependencia('Empresas com este porte', 0, '');
    }

    /**
     * @param   list<Dependencia>  $dependencias  O que depende do registro.
     */
    private function excluir(array $dependencias = []): ExcluirDefinitivamente
    {
        $verificador = new VerificadorFixo($dependencias);

        return new ExcluirDefinitivamente($this->repositorio, $verificador, $this->portas->comuns);
    }
}
