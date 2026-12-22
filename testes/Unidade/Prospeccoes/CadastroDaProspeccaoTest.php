<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\CriarProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\NovaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\NomesDosColaboradores;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Qualificar;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\TrilhaDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\TrocarLider;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada as R;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Qualificacao;
use Prometheus\Testes\Unidade\Dubles\RelogioParado;

final class CadastroDaProspeccaoTest extends TestCase
{
    private const ID = CenarioDaProspeccao::ID;

    private const USUARIO = CenarioDaProspeccao::USUARIO;

    private CenarioDaProspeccao $cenario;

    protected function setUp(): void
    {
        $this->cenario                     = new CenarioDaProspeccao('2027-01-01 01:00:00');
        $this->cenario->vizinhos->empresas = [
            5 => ['raiz' => '12345678', 'ativa' => true],
            6 => ['raiz' => 'x', 'ativa' => false],
        ];
    }

    #[Test]
    #[TestDox('RN-04: cria em Triagem com o código pelo sequencial do ano de abertura em São Paulo e o número da raiz')]
    public function cria(): void
    {
        $this->cenario->prospeccoes->sequenciais = ['#2026' => 41, '12345678#2026' => 2];
        $nova                                    = new NovaProspeccao(5, 'porta_1', 30, 9);

        $id = (new CriarProspeccao($this->cenario->portasDaProspeccao))->executar($nova, self::USUARIO);

        self::assertSame(['PROS-2026-0042', 3, self::USUARIO], [$nova->codigo, $nova->numero, $nova->criadoPor]);
        self::assertSame('2026-12-31', $nova->abertura?->format('Y-m-d'));
        self::assertSame([$id], $this->cenario->fluxo->iniciadas);
        self::assertSame(
            ['codigo' => 'PROS-2026-0042', 'empresa_id' => 5, 'porta_entrada' => 'porta_1', 'lider_id' => 30],
            $this->cenario->portas->auditoria->unico()->depois()
        );
    }

    #[Test]
    #[TestDox('RF-PRO-001: recusa a prospecção de empresa inativa ou inexistente, sem Líder ou sem porta')]
    public function recusaCriacao(): void
    {
        $criar = new CriarProspeccao($this->cenario->portasDaProspeccao);

        Recusa::esperar($this, R::EMPRESA_INATIVA, fn () => $criar->executar(new NovaProspeccao(6, 'p', 30), 1));
        Recusa::esperar($this, R::EMPRESA_INATIVA, fn () => $criar->executar(new NovaProspeccao(7, 'p', 30), 1));
        Recusa::esperar($this, R::SEM_LIDER, fn () => new NovaProspeccao(5, 'p', 0));
        Recusa::esperar($this, R::PORTA_VAZIA, fn () => new NovaProspeccao(5, ' ', 30));
        self::assertSame([], $this->cenario->prospeccoes->criadas);
    }

    #[Test]
    #[TestDox('RF-DEM-014: a qualificação grava o resultado e só põe o TRL inicial se a prospecção não tem')]
    public function qualifica(): void
    {
        $qualificar = new Qualificar($this->cenario->portasDaProspeccao, $this->cenario->portas->bloqueio);
        $q          = (new Qualificacao('aderente', 'dados', ['simulacao', 'manufatura'], 'pdi'))->comTrlInicial(4);

        $qualificar->executar(self::ID, $q, self::USUARIO);
        $qualificar->executar(self::ID, $q->comTrlInicial(7), self::USUARIO);

        $eventos = $this->cenario->portas->auditoria->eventos;
        self::assertSame(
            ['resultado_aderencia' => 'aderente', 'area' => 'dados', 'areas_apoio' => 'simulacao,manufatura',
                'natureza' => 'pdi', 'trl_inicial' => 4],
            $eventos[0]->depois()
        );
        self::assertSame(4, $eventos[1]->depois()['trl_inicial']);
    }

    #[Test]
    #[TestDox('RN-72: a qualificação exige o bloqueio e recusa a prospecção encerrada ou inexistente')]
    public function recusaQualificacao(): void
    {
        $qualificar = new Qualificar($this->cenario->portasDaProspeccao, $this->cenario->portas->bloqueio);
        $q          = new Qualificacao('aderente', 'dados', [], 'pdi');
        $this->cenario->portas->abrir(8, self::USUARIO);

        Recusa::esperar($this, R::INEXISTENTE, fn () => $qualificar->executar(8, $q, self::USUARIO));
        $this->cenario->prospeccoes->status[self::ID] = Etapas::RECUSADA;
        Recusa::esperar($this, R::JA_ENCERRADA, fn () => $qualificar->executar(self::ID, $q, self::USUARIO));
        $this->expectException(SemBloqueio::class);
        $qualificar->executar(self::ID, $q, 99);
    }

    #[Test]
    #[TestDox('RF-DEL-008: o aceite da delegação troca o Líder, com o anterior e o novo na auditoria')]
    public function trocaLider(): void
    {
        $this->cenario->vizinhos->colaboradoresAtivos = [31];
        $this->cenario->prospeccoes->lideres[self::ID] = 30;

        $this->trocarLider()->executar(self::ID, 31, self::USUARIO);

        self::assertSame(31, $this->cenario->prospeccoes->lideres[self::ID]);
        $evento = $this->cenario->portas->auditoria->unico();
        self::assertSame(AcaoAuditada::DELEGACAO_DA_CONDUCAO, $evento->acao);
        self::assertSame(
            [['lider_id' => 30, 'pessoa' => 'Colaborador 30'], ['lider_id' => 31, 'pessoa' => 'Colaborador 31']],
            [$evento->antes(), $evento->depois()]
        );
    }

    #[Test]
    #[TestDox('RN-02: recusa Líder vazio, inativo, na prospecção encerrada ou inexistente')]
    public function recusaLider(): void
    {
        $trocar = $this->trocarLider();
        $this->cenario->vizinhos->colaboradoresAtivos = [31];
        $this->cenario->portas->abrir(8, self::USUARIO);

        Recusa::esperar($this, R::SEM_LIDER, fn () => $trocar->executar(self::ID, 0, self::USUARIO));
        Recusa::esperar($this, R::LIDER_INATIVO, fn () => $trocar->executar(self::ID, 32, self::USUARIO));
        Recusa::esperar($this, R::INEXISTENTE, fn () => $trocar->executar(8, 31, self::USUARIO));
        $this->cenario->prospeccoes->status[self::ID] = Etapas::ACEITA;
        Recusa::esperar($this, R::JA_ENCERRADA, fn () => $trocar->executar(self::ID, 31, self::USUARIO));
        self::assertSame([], $this->cenario->prospeccoes->lideres);
    }

    #[Test]
    #[TestDox('RS-08: a trilha da prospecção recusa contexto vazio')]
    public function trilhaSemContexto(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new TrilhaDaProspeccao(
            $this->cenario->portas->auditoria,
            $this->cenario->portas->transacao,
            new RelogioParado('2026-12-11'),
            ''
        );
    }

    private function trocarLider(): TrocarLider
    {
        $nomes = new class implements NomesDosColaboradores {
            public function nome(int $colaboradorId): string
            {
                return 'Colaborador ' . $colaboradorId;
            }
        };

        return new TrocarLider($this->cenario->portasDaProspeccao, $this->cenario->portas->bloqueio, $nomes);
    }
}
