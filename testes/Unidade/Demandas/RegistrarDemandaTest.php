<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Demandas;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Contextos;
use Prometheus\Component\Demandas\Administrator\Aplicacao\NovaDemanda;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;

final class RegistrarDemandaTest extends TestCase
{
    private const QUEM_REGISTRA = 10;

    private const SEU_COLABORADOR = 30;

    private const ESCOLHIDO = 31;

    private CenarioDaDemanda $cenario;

    protected function setUp(): void
    {
        $this->cenario                                 = new CenarioDaDemanda();
        $this->cenario->vizinhos->colaboradorDaConta   = [self::QUEM_REGISTRA => self::SEU_COLABORADOR];
        $this->cenario->vizinhos->aptos                = [self::ESCOLHIDO];
        $this->cenario->vizinhos->anteriores           = [[5, 77]];
    }

    #[Test]
    #[TestDox('RF-PRO-001: registra a demanda e cria a prospecção em Triagem, com quem registra como Líder')]
    public function registra(): void
    {
        $nova                = new NovaDemanda(5, 'porta_1', 77);
        $nova->descricao     = 'Gêmeo digital da linha';
        $nova->dataDoContato = new \DateTimeImmutable('2026-12-11');
        $nova->pessoas       = [['contato_id' => 3, 'ponto_focal' => 1]];

        $id = $this->cenario->registrar()->executar($nova, self::QUEM_REGISTRA);

        self::assertSame(
            ['empresa_id' => 5, 'porta_entrada' => 'porta_1', 'lider_id' => self::SEU_COLABORADOR, 'demanda_id' => 1,
                'pessoas' => [['contato_id' => 3, 'ponto_focal' => 1]]],
            $this->cenario->vizinhos->prospeccoes[$id]
        );
        $evento = $this->cenario->portas->auditoria->unico();
        self::assertSame(
            [Contextos::DEMANDA, 1, AcaoAuditada::CRIACAO],
            [$evento->contexto, $evento->registroId, $evento->acao]
        );
        self::assertSame(
            ['empresa_id' => 5, 'porta_entrada' => 'porta_1', 'prospeccao_anterior_id' => 0,
                'data_contato' => '2026-12-11', 'descricao' => 'Gêmeo digital da linha'],
            $evento->depois()
        );
        self::assertSame([], $this->cenario->questionario->respostas);
    }

    #[Test]
    #[TestDox('RN-22: na porta 4 a demanda guarda a prospecção anterior encerrada da mesma raiz do CNPJ')]
    public function reativacao(): void
    {
        $this->cenario->registrar()->executar(new NovaDemanda(5, 'porta_4', 77), self::QUEM_REGISTRA);

        self::assertSame(77, $this->cenario->portas->auditoria->unico()->depois()['prospeccao_anterior_id']);
        Recusa::esperar($this, DemandaRecusada::ANTERIOR_INVALIDA, fn () => $this->cenario->registrar()
            ->executar(new NovaDemanda(6, 'porta_4', 77), self::QUEM_REGISTRA));
        Recusa::esperar($this, DemandaRecusada::SEM_EMPRESA, fn () => new NovaDemanda(0, 'porta_1'));
    }

    #[Test]
    #[TestDox('RN-02: a conta sem colaborador ativo escolhe o Líder, ativo e apto a conduzir')]
    public function liderEscolhido(): void
    {
        $id = $this->cenario->registrar()->executar(new NovaDemanda(5, 'porta_1'), 11, self::ESCOLHIDO);

        self::assertSame(self::ESCOLHIDO, $this->cenario->vizinhos->prospeccoes[$id]['lider_id']);
    }

    #[Test]
    #[TestDox('RN-02: recusa o Líder escolhido por quem tem colaborador, a falta de escolha e o escolhido inapto')]
    public function recusaLider(): void
    {
        $nova = new NovaDemanda(5, 'porta_1');

        Recusa::esperar($this, DemandaRecusada::LIDER_INDEVIDO, fn () => $this->cenario->registrar()
            ->executar($nova, self::QUEM_REGISTRA, self::ESCOLHIDO));
        Recusa::esperar($this, DemandaRecusada::SEM_COLABORADOR, fn () => $this->cenario->registrar()
            ->executar($nova, 11));
        Recusa::esperar($this, DemandaRecusada::LIDER_INVALIDO, fn () => $this->cenario->registrar()
            ->executar($nova, 11, 99));
        self::assertSame([], $this->cenario->demandas->demandas);
    }

    #[Test]
    #[TestDox('RF-DEM-001: recusa o contato com data futura, contada no fuso de São Paulo')]
    public function contatoFuturo(): void
    {
        $cenario                               = new CenarioDaDemanda('2026-12-12 01:00:00');
        $cenario->vizinhos->colaboradorDaConta = [self::QUEM_REGISTRA => self::SEU_COLABORADOR];
        $hoje                                  = new NovaDemanda(5, 'porta_1');
        $hoje->dataDoContato                   = new \DateTimeImmutable('2026-12-11');
        $amanha                                = new NovaDemanda(5, 'porta_1');
        $amanha->dataDoContato                 = new \DateTimeImmutable('2026-12-12');

        $cenario->registrar()->executar($hoje, self::QUEM_REGISTRA);
        Recusa::esperar($this, DemandaRecusada::CONTATO_FUTURO, fn () => $cenario->registrar()
            ->executar($amanha, self::QUEM_REGISTRA));
    }

    #[Test]
    #[TestDox('RF-DEM-009: o questionário respondido no registro grava a resposta e a qualificação na mesma transação')]
    public function comQuestionario(): void
    {
        $nova           = new NovaDemanda(5, 'porta_1');
        $nova->versao   = 1;
        $nova->escolhas = [0 => 0, 1 => 0];

        $id = $this->cenario->registrar()->executar($nova, self::QUEM_REGISTRA);

        self::assertSame($id, $this->cenario->questionario->respostas[0]['prospeccao']);
        self::assertSame(
            ['resultado_aderencia' => 'alta', 'area' => 'dados', 'areas_apoio' => ['simulacao'], 'natureza' => 'pdi',
                'trl_inicial' => 6],
            $this->cenario->vizinhos->qualificacoes[$id]
        );
        self::assertSame(1, $this->cenario->portas->transacao->confirmadas);
    }

    #[Test]
    #[TestDox('RF-DEM-009: questionário incompleto no registro não grava nem a demanda nem a prospecção')]
    public function questionarioIncompletoDesfazTudo(): void
    {
        $nova           = new NovaDemanda(5, 'porta_1');
        $nova->versao   = 1;
        $nova->escolhas = [0 => 1];

        Recusa::esperar($this, DemandaRecusada::FALTA_RESPOSTA, fn () => $this->cenario->registrar()
            ->executar($nova, self::QUEM_REGISTRA), 2);
        self::assertSame([], $this->cenario->demandas->demandas);
        self::assertSame([], $this->cenario->vizinhos->prospeccoes);
        self::assertSame(1, $this->cenario->portas->transacao->desfeitas);
    }
}
