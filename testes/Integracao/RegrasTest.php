<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Parametro\Vigencia;
use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeCancelamento;
use Prometheus\Component\Regras\Administrator\Aplicacao\PedidoDeVigencia;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

/**
 * Vigências dos parâmetros gravadas no banco pelo com_prometheus_regras, sobre o parâmetro semeado do prazo do
 * bloqueio (15 minutos).
 */
final class RegrasTest extends TesteComBanco
{
    private const CODIGO     = 'bloqueio.expira_minutos';
    private const PARAMETROS = '#__prometheus_regras_parametro';
    private const VIGENCIAS  = '#__prometheus_regras_vigencia';

    private int $parametro;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parametro = (int) $this->db->setQuery(
            $this->db->createQuery()->select('id')->from(self::PARAMETROS)
                ->where($this->db->quoteName('codigo') . ' = ' . $this->db->quote(self::CODIGO))
        )->loadResult();
    }

    #[Test]
    #[TestDox('RD-07: a vigência agendada para amanhã não muda o valor de hoje e passa a valer no início dela')]
    public function agendadaNaoMudaHoje(): void
    {
        $amanha = $this->agendar('20');

        $parametro = $this->regras()->porCodigo(self::CODIGO);
        self::assertSame('15', $this->regras()->valor(self::CODIGO));
        self::assertSame('15', $parametro->valorEm($amanha->modify('-1 second')));
        self::assertSame('20', $parametro->valorEm($amanha));
        self::assertSame(2, $this->contar(self::VIGENCIAS, 'parametro_id = ' . $this->parametro));
    }

    #[Test]
    #[TestDox('RF-REG-003: agendar uma vigência grava na trilha o valor de antes, o novo e o motivo')]
    public function agendarAudita(): void
    {
        $amanha = $this->agendar('20');

        $evento = $this->eventos(RegrasComponent::CONTEXTO_PARAMETRO, $this->parametro)[0];
        self::assertSame(AcaoAuditada::VIGENCIA, $evento->acao);
        self::assertSame(['valor' => '15'], json_decode($evento->antes, true));
        self::assertSame(['valor' => '20', 'inicio' => $amanha->format(DATE_ATOM)], json_decode($evento->depois, true));
        self::assertSame('Prazo maior para o teste', $evento->motivo);
    }

    #[Test]
    #[TestDox('RF-REG-003: cancelar a vigência futura a inativa com motivo, devolve o prazo aberto e audita')]
    public function cancelarAgendada(): void
    {
        $amanha   = $this->agendar('20');
        $agendada = (int) $this->db->setQuery(
            $this->db->createQuery()->select('id')->from(self::VIGENCIAS)
                ->where('parametro_id = ' . $this->parametro)
                ->where($this->db->quoteName('inicio') . ' = ' . $this->db->quote($amanha->format('Y-m-d H:i:s')))
        )->loadResult();

        $this->regras()->cancelarVigencia()
            ->executar(new PedidoDeCancelamento($this->parametro, $agendada, self::admin(), 'Agendada por engano'));

        $linha = $this->linha(self::VIGENCIAS, $agendada);
        self::assertSame(['inativo', 'Agendada por engano'], [$linha['situacao'], $linha['motivo_inativacao']]);
        self::assertSame('15', $this->regras()->porCodigo(self::CODIGO)->valorEm($amanha->modify('+1 day')));
        self::assertCount(2, $this->eventos(RegrasComponent::CONTEXTO_PARAMETRO, $this->parametro));
    }

    #[Test]
    #[TestDox('RF-BAS-007: sem o bloqueio do parâmetro, a vigência não se agenda')]
    public function semBloqueioNaoAgenda(): void
    {
        $this->expectException(SemBloqueio::class);

        try {
            $this->regras()->agendarVigencia()->executar(new PedidoDeVigencia(
                $this->parametro,
                self::admin(),
                new Vigencia('20', $this->amanha(), null, 'Sem bloqueio')
            ));
        } finally {
            self::assertSame(1, $this->contar(self::VIGENCIAS, 'parametro_id = ' . $this->parametro));
        }
    }

    private function agendar(string $valor): \DateTimeImmutable
    {
        $amanha = $this->amanha();
        $this->abrir(self::PARAMETROS, $this->parametro);
        $this->regras()->agendarVigencia()->executar(new PedidoDeVigencia(
            $this->parametro,
            self::admin(),
            new Vigencia($valor, $amanha, null, 'Prazo maior para o teste')
        ));

        return $amanha;
    }

    private function amanha(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('@' . (time() + 86400));
    }

    private function regras(): RegrasComponent
    {
        return self::componente(RegrasComponent::class);
    }
}
