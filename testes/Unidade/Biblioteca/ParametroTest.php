<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Biblioteca;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Parametro\Parametro;
use Prometheus\Biblioteca\Parametro\Vigencia;
use Prometheus\Biblioteca\Parametro\VigenciaRecusada;

final class ParametroTest extends TestCase
{
    private const HOJE = '2026-12-04 12:00:00';

    #[Test]
    #[TestDox('RD-07: a vigência vale do início, inclusive, até o fim, exclusive')]
    public function vigenciaValeDoInicioAteOFim(): void
    {
        $vigencia = new Vigencia('15', $this->em('2026-12-01'), $this->em('2026-12-10'), 'semente');

        self::assertTrue($vigencia->contem($this->em('2026-12-01')));
        self::assertTrue($vigencia->contem($this->em('2026-12-09 23:59:59')));
        self::assertFalse($vigencia->contem($this->em('2026-12-10')));
        self::assertFalse($vigencia->contem($this->em('2026-11-30 23:59:59')));
    }

    #[Test]
    #[TestDox('RF-REG-003: recusa vigência sem motivo')]
    public function recusaVigenciaSemMotivo(): void
    {
        $this->expectExceptionObject(new VigenciaRecusada(VigenciaRecusada::MOTIVO_VAZIO));

        new Vigencia('15', $this->em('2026-12-01'), null, ' ');
    }

    #[Test]
    #[TestDox('RD-07: recusa vigência que termina antes de começar')]
    public function recusaFimAntesDoInicio(): void
    {
        $this->expectExceptionObject(new VigenciaRecusada(VigenciaRecusada::FIM_ANTES_DO_INICIO));

        new Vigencia('15', $this->em('2026-12-01'), $this->em('2026-12-01'), 'semente');
    }

    #[Test]
    #[TestDox('RD-07: recusa parâmetro com vigências sobrepostas')]
    public function recusaSobreposicao(): void
    {
        $this->expectExceptionObject(new VigenciaRecusada(VigenciaRecusada::SOBREPOSICAO));

        new Parametro('bloqueio.expira_minutos', [
            new Vigencia('15', $this->em('2026-12-01'), null, 'semente'),
            new Vigencia('20', $this->em('2026-12-05'), null, 'mudança'),
        ]);
    }

    #[Test]
    #[TestDox('RD-07: o valor num instante é o da vigência que o contém, em qualquer ordem de cadastro')]
    public function valorNoInstante(): void
    {
        $parametro = new Parametro('bloqueio.expira_minutos', [
            new Vigencia('20', $this->em('2026-12-05'), null, 'mudança'),
            new Vigencia('15', $this->em('2026-12-01'), $this->em('2026-12-05'), 'semente'),
        ]);

        self::assertSame('15', $parametro->valorEm($this->em('2026-12-04')));
        self::assertSame('20', $parametro->valorEm($this->em('2026-12-05')));
        self::assertSame('15', $parametro->vigencias()[0]->valor);
    }

    #[Test]
    #[TestDox('RD-07: antes da primeira vigência não há valor')]
    public function semVigenciaNoInstante(): void
    {
        $parametro = new Parametro('moeda_base', [new Vigencia('BRL', $this->em('2026-12-01'), null, 'semente')]);

        $this->expectExceptionObject(new VigenciaRecusada(VigenciaRecusada::SEM_VIGENCIA));

        $parametro->valorEm($this->em('2026-11-30'));
    }

    #[Test]
    #[TestDox('RD-07: agendar vigência não muda o valor de hoje, mostra a próxima e encerra a atual no início dela')]
    public function agendarNaoMudaOValorDeHoje(): void
    {
        $hoje      = $this->em(self::HOJE);
        $parametro = $this->semente();

        $depois = $parametro->agendar(new Vigencia('30', $this->em('2026-12-20'), null, 'mudança'), $hoje);

        self::assertSame('15', $depois->valorEm($hoje));
        self::assertSame('30', $depois->proxima($hoje)?->valor);
        self::assertSame('30', $depois->valorEm($this->em('2026-12-20')));
        self::assertEquals($this->em('2026-12-20'), $depois->vigencias()[0]->fim);
        self::assertNull($parametro->proxima($hoje));
    }

    #[Test]
    #[TestDox('RD-07: mudar é criar vigência; nada se apaga nem se sobrescreve')]
    public function agendarGuardaAVigenciaAnterior(): void
    {
        $depois = $this->semente()->agendar(
            new Vigencia('30', $this->em('2026-12-20'), null, 'mudança'),
            $this->em(self::HOJE)
        );

        self::assertCount(2, $depois->vigencias());
        self::assertSame('15', $depois->vigencias()[0]->valor);
        self::assertSame('semente', $depois->vigencias()[0]->motivo);
    }

    #[Test]
    #[TestDox('RF-REG-001: a vigência que começa hoje, numa hora que já passou, começa agora')]
    public function vigenciaDeHojeComecaAgora(): void
    {
        $hoje = $this->em(self::HOJE);

        $depois = $this->semente()->agendar(new Vigencia('30', $this->em('2026-12-04'), null, 'mudança'), $hoje);

        self::assertSame('30', $depois->valorEm($hoje));
        self::assertSame('15', $depois->valorEm($hoje->modify('-1 second')));
    }

    #[Test]
    #[TestDox('RD-07: recusa vigência agendada para um dia que já passou')]
    public function recusaInicioNoPassado(): void
    {
        $this->expectExceptionObject(new VigenciaRecusada(VigenciaRecusada::INICIO_NO_PASSADO));

        $this->semente()->agendar(new Vigencia('30', $this->em('2026-12-03'), null, 'mudança'), $this->em(self::HOJE));
    }

    #[Test]
    #[TestDox('RD-07: recusa agendar vigência que já traz o fim')]
    public function recusaAgendadaComFim(): void
    {
        $this->expectExceptionObject(new VigenciaRecusada(VigenciaRecusada::AGENDADA_COM_FIM));

        $this->semente()->agendar(
            new Vigencia('30', $this->em('2026-12-20'), $this->em('2026-12-30'), 'mudança'),
            $this->em(self::HOJE)
        );
    }

    private function semente(): Parametro
    {
        return new Parametro('bloqueio.expira_minutos', [new Vigencia('15', $this->em('2026-12-01'), null, 'semente')]);
    }

    private function em(string $instante): \DateTimeImmutable
    {
        return new \DateTimeImmutable($instante, new \DateTimeZone('UTC'));
    }
}
