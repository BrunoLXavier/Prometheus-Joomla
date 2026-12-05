<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Empresas;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Empresas\Administrator\Aplicacao\GerarSiglaDaRaiz;
use Prometheus\Component\Empresas\Administrator\Aplicacao\PedidoDeSigla;
use Prometheus\Component\Empresas\Administrator\Dominio\EmpresaRecusada;
use Prometheus\Testes\Unidade\Dubles\AuditoriaEmMemoria;
use Prometheus\Testes\Unidade\Dubles\SiglasEmMemoria;

/**
 * A sigla nasce com a primeira empresa da raiz e é única (RF-ORG-006; pontos de atenção 2 e 3 do plano).
 */
final class GerarSiglaDaRaizTest extends TestCase
{
    private const CONTEXTO = 'com_prometheus_empresas.empresa';

    private SiglasEmMemoria $siglas;

    private AuditoriaEmMemoria $auditoria;

    protected function setUp(): void
    {
        $this->siglas    = new SiglasEmMemoria();
        $this->auditoria = new AuditoriaEmMemoria();
    }

    #[Test]
    #[TestDox('RF-ORG-006: a primeira empresa da raiz gera a sigla e a auditoria registra a criação com a raiz')]
    public function geraEAudita(): void
    {
        self::assertSame('ABC', $this->gerar('11222333', 'Alfa Beta Comércio Ltda', 7));

        $evento = $this->auditoria->unico();
        self::assertSame([self::CONTEXTO, 7, AcaoAuditada::CRIACAO, 42], [
            $evento->contexto, $evento->registroId, $evento->acao, $evento->usuarioId,
        ]);
        self::assertSame(['sigla' => 'ABC', 'raiz' => '11222333'], $evento->depois());
    }

    #[Test]
    #[TestDox('RF-ORG-006: a matriz gravada depois da unidade herda a sigla da raiz, sem gerar outra nem auditar')]
    public function matrizHerdaDaUnidade(): void
    {
        $this->siglas->siglas['11222333'] = 'UNI';

        self::assertSame('UNI', $this->gerar('11222333', 'Outra Razão Social', 8));
        self::assertSame([], $this->siglas->tentadas);
        self::assertSame([], $this->auditoria->eventos);
    }

    #[Test]
    #[TestDox('RF-ORG-006: sigla de outra raiz, sem diferença de maiúsculas, faz a nova tentar o próximo algarismo')]
    public function siglaRepetidaGanhaAlgarismo(): void
    {
        $this->siglas->siglas = ['44555666' => 'abc', '77888999' => 'ABC2'];

        self::assertSame('ABC3', $this->gerar('11222333', 'Alfa Beta Comércio', 7));
        self::assertSame(['ABC', 'ABC2', 'ABC3'], $this->siglas->tentadas);
        self::assertSame(['sigla' => 'ABC3', 'raiz' => '11222333'], $this->auditoria->unico()->depois());
    }

    #[Test]
    #[TestDox('RF-ORG-006: se outra gravação da mesma raiz reserva a sigla antes, fica a dela, sem erro nem auditoria')]
    public function corridaNaMesmaRaiz(): void
    {
        $this->siglas->corrida['11222333'] = 'XYZ';

        self::assertSame('XYZ', $this->gerar('11222333', 'Alfa Beta Comércio', 7));
        self::assertSame([], $this->auditoria->eventos);
    }

    #[Test]
    #[TestDox('RF-ORG-006: esgotadas as 99 candidatas, recusa por falta de sigla')]
    public function esgotaAsCandidatas(): void
    {
        $this->siglas->siglas['00000000'] = 'ABC';

        for ($n = 2; $n <= 99; $n++) {
            $this->siglas->siglas[sprintf('%08d', $n)] = 'ABC' . $n;
        }

        $this->expectExceptionObject(new EmpresaRecusada(EmpresaRecusada::SEM_SIGLA));
        $this->gerar('11222333', 'Alfa Beta Comércio', 7);
    }

    private function gerar(string $raiz, string $razao, int $empresaId): string
    {
        return (new GerarSiglaDaRaiz($this->siglas, $this->auditoria, self::CONTEXTO))
            ->executar(new PedidoDeSigla($raiz, $razao, $empresaId, 42));
    }
}
