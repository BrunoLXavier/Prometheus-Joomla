<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Regras;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\Vigencia;
use Prometheus\Component\Regras\Administrator\Aplicacao\AgendarVigencia;
use Prometheus\Component\Regras\Administrator\Aplicacao\CancelarVigencia;
use Prometheus\Component\Regras\Administrator\Aplicacao\ConferenciaDaMoeda;
use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeCancelamento;
use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeVigencia;
use Prometheus\Component\Regras\Administrator\Dominio\CancelamentoRecusado;
use Prometheus\Component\Regras\Administrator\Dominio\TipoDoParametro;
use Prometheus\Component\Regras\Administrator\Dominio\ValorRecusado;
use Prometheus\Testes\Unidade\Dubles\MoedasEmMemoria;
use Prometheus\Testes\Unidade\Dubles\ParametrosEmMemoria;
use Prometheus\Testes\Unidade\Dubles\Portas;
use Prometheus\Testes\Unidade\Dubles\RelogioParado;

final class VigenciasTest extends TestCase
{
    private const ADMIN = 42;

    private const AGORA = '2026-12-04 12:00:00.654321';

    private ParametrosEmMemoria $parametros;

    private Portas $portas;

    protected function setUp(): void
    {
        $this->parametros = new ParametrosEmMemoria();
        $this->portas     = new Portas('com_prometheus_regras.parametro');
        $semente          = new Parametro('bloqueio.expira_minutos', [
            new Vigencia('15', $this->em('2026-12-01'), null, 'semente'),
        ]);
        $this->parametros->guardar(1, $semente, TipoDoParametro::Minutos);
        $this->portas->abrir(1, self::ADMIN);
    }

    #[Test]
    #[TestDox('RD-07: agendar nova vigência não muda o valor de hoje e a mudança é auditada com o motivo')]
    public function agendaEAudita(): void
    {
        $this->agendar()->executar($this->pedido('20', '2026-12-20', 'pedido da coordenação'));

        $parametro = $this->parametros->porCodigo('bloqueio.expira_minutos');
        self::assertSame('15', $parametro->valorEm($this->em(self::AGORA)));
        self::assertSame('20', $parametro->proxima($this->em(self::AGORA))?->valor);
        $evento = $this->portas->auditoria->unico();
        self::assertSame(AcaoAuditada::VIGENCIA, $evento->acao);
        self::assertSame(['valor' => '15'], $evento->antes());
        self::assertSame(['valor' => '20', 'inicio' => '2026-12-20T00:00:00+00:00'], $evento->depois());
        self::assertSame('pedido da coordenação', $evento->motivo());
    }

    #[Test]
    #[TestDox('RF-REG-001: a vigência de hoje começa agora, sem as frações de segundo')]
    public function vigenciaDeHojeComecaAgora(): void
    {
        $this->agendar()->executar($this->pedido('20', '2026-12-04', 'urgente'));

        $depois = $this->portas->auditoria->unico()->depois();
        self::assertSame(['valor' => '20', 'inicio' => '2026-12-04T12:00:00+00:00'], $depois);
        $parametro = $this->parametros->porCodigo('bloqueio.expira_minutos');
        self::assertSame('20', $parametro->valorEm($this->em(self::AGORA)));
    }

    #[Test]
    #[TestDox('RF-BAS-007: recusa agendar vigência sem o bloqueio do parâmetro')]
    public function recusaSemBloqueio(): void
    {
        $this->expectException(SemBloqueio::class);

        try {
            $vigencia = new Vigencia('20', $this->em('2026-12-20'), null, 'x');
            $this->agendar()->executar(new PedidoDeVigencia(1, 99, $vigencia));
        } finally {
            self::assertSame([], $this->portas->auditoria->eventos);
        }
    }

    #[Test]
    #[TestDox('RF-REG-001: recusa vigência com valor fora do tipo do parâmetro')]
    public function recusaValorForaDoTipo(): void
    {
        $this->expectExceptionObject(new ValorRecusado(TipoDoParametro::Minutos));

        $this->agendar()->executar($this->pedido('quinze', '2026-12-20', 'x'));
    }

    #[Test]
    #[TestDox('RD-07: cancela a vigência futura, com motivo e auditoria, e a anterior volta a valer sem fim')]
    public function cancelaAFutura(): void
    {
        $this->agendar()->executar($this->pedido('20', '2026-12-20', 'mudança'));
        $this->parametros->numerarVigencia(5, 1, $this->em('2026-12-20'));

        $this->cancelar()->executar(new PedidoDeCancelamento(1, 5, self::ADMIN, 'desistimos'));

        $parametro = $this->parametros->porCodigo('bloqueio.expira_minutos');
        self::assertCount(1, $parametro->vigencias());
        self::assertNull($parametro->vigencias()[0]->fim);
        self::assertNull($parametro->proxima($this->em(self::AGORA)));
        self::assertSame('desistimos', $this->parametros->canceladas[5]);
        $evento = $this->portas->auditoria->eventos[1];
        self::assertSame(['valor' => '20', 'inicio' => '2026-12-20T00:00:00+00:00'], $evento->antes());
        self::assertSame([], $evento->depois());
        self::assertSame('desistimos', $evento->motivo());
    }

    #[Test]
    #[TestDox('RD-07: recusa cancelar a vigência que já começou')]
    public function recusaCancelarAQueComecou(): void
    {
        $this->parametros->numerarVigencia(4, 1, $this->em('2026-12-01'));

        $this->expectExceptionObject(new CancelamentoRecusado(CancelamentoRecusado::JA_COMECOU));

        try {
            $this->cancelar()->executar(new PedidoDeCancelamento(1, 4, self::ADMIN, 'teste'));
        } finally {
            self::assertSame([], $this->parametros->canceladas);
        }
    }

    #[Test]
    #[TestDox('RD-07: recusa cancelar vigência que o parâmetro não tem')]
    public function recusaCancelarInexistente(): void
    {
        $this->parametros->numerarVigencia(6, 1, $this->em('2026-12-25'));

        $this->expectExceptionObject(new CancelamentoRecusado(CancelamentoRecusado::INEXISTENTE));

        $this->cancelar()->executar(new PedidoDeCancelamento(1, 6, self::ADMIN, 'teste'));
    }

    private function agendar(): AgendarVigencia
    {
        return new AgendarVigencia(
            $this->parametros,
            new ConferenciaDaMoeda($this->parametros, new MoedasEmMemoria()),
            new RelogioParado(self::AGORA),
            $this->portas->comuns
        );
    }

    private function cancelar(): CancelarVigencia
    {
        return new CancelarVigencia($this->parametros, new RelogioParado(self::AGORA), $this->portas->comuns);
    }

    private function pedido(string $valor, string $inicio, string $motivo): PedidoDeVigencia
    {
        return new PedidoDeVigencia(1, self::ADMIN, new Vigencia($valor, $this->em($inicio), null, $motivo));
    }

    private function em(string $instante): \DateTimeImmutable
    {
        return new \DateTimeImmutable($instante, new \DateTimeZone('UTC'));
    }
}
