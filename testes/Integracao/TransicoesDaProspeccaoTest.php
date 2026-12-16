<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\DecisaoDaCoordenacao as Decisao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

/**
 * As transições da prospecção no com_workflow, com a regra dos requisitos (plg_workflow_prometheus), as dispensas das
 * Regras e o histórico de status da Auditoria na mesma transação (RN-71 a RN-73, RN-39; decisão que encerra, 3.15).
 */
final class TransicoesDaProspeccaoTest extends TesteComBanco
{
    use EntradaFicticia;

    private const HISTORICO = 'jos_prometheus_auditoria_status_historico';

    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        self::ligarPlugins();
        $empresa  = $this->empresa('11444777000161', 'Empresa Fictícia das Transições');
        $this->id = $this->prospeccao($empresa, $this->colaborador('Líder Fictício', 'scf'));
        $this->abrir(self::PROSPECCOES, $this->id);
    }

    #[Test]
    #[TestDox('RN-71: a transição com requisito pendente é recusada e a prospecção fica na Triagem, sem histórico')]
    public function transicaoRecusada(): void
    {
        self::assertSame(Etapas::TRIAGEM, $this->statusDe($this->id));

        try {
            $this->mudar(Etapas::APRESENTACAO);
            self::fail('Aceitou a transição com requisitos pendentes');
        } catch (ProspeccaoRecusada $e) {
            self::assertSame(ProspeccaoRecusada::TRANSICAO_RECUSADA, $e->codigo);
        }

        self::assertSame(Etapas::TRIAGEM, $this->statusDe($this->id));
        self::assertSame(0, $this->historico($this->id));
    }

    #[Test]
    #[TestDox('RN-71, RF-REG-002: com os requisitos dispensados, a transição passa, grava o histórico e encerra')]
    public function transicaoAceitaComDispensas(): void
    {
        $this->noGrupo('coordenacao');
        $transicao = $this->transicao(Etapas::TRIAGEM, Etapas::APRESENTACAO);
        $regras    = self::componente(RegrasComponent::class);

        foreach ($regras->requisitos($transicao) as $requisito) {
            $regras->dispensar($requisito['id'], ProspeccoesComponent::CONTEXTO, $this->id, 'Dispensa fictícia');
        }

        self::assertCount(6, $regras->dispensados($transicao, ProspeccoesComponent::CONTEXTO, $this->id));

        $this->mudar(Etapas::APRESENTACAO);

        self::assertSame(Etapas::APRESENTACAO, $this->statusDe($this->id));
        self::assertSame(1, $this->historico($this->id));
        self::assertSame([], $regras->dispensados($transicao, ProspeccoesComponent::CONTEXTO, $this->id));
        self::assertSame(6, $this->contar(
            '#__prometheus_regras_dispensa',
            "situacao = 'encerrada' AND registro_id = {$this->id}"
        ));
    }

    #[Test]
    #[TestDox('RN-39, RN-72: a decisão "fora do perfil" encerra em Não aderente, com o histórico na mesma transação')]
    public function decisaoQueEncerra(): void
    {
        $this->gravarNaProspeccao($this->id, [
            'decisao_aderencia'   => Decisao::FORA,
            'causa_nao_conversao' => 'fora_de_perfil',
            'data_decisao'        => '2026-12-01',
        ]);

        self::assertTrue(self::prospeccoes()->decidirAderencia($this->id, ''));

        self::assertSame(Etapas::NAO_ADERENTE, $this->statusDe($this->id));
        self::assertSame(1, $this->historico($this->id));
        self::assertTrue(self::prospeccoes()->secaoEditavel($this->id, 'observacoes'));
        self::assertFalse(self::prospeccoes()->secaoEditavel($this->id, 'triagem'));
    }

    #[Test]
    #[TestDox('RN-39: "encaminhar" sem a justificativa é recusada com as pendências, e nada muda')]
    public function encaminharSemJustificativa(): void
    {
        $this->gravarNaProspeccao($this->id, [
            'decisao_aderencia'   => Decisao::ENCAMINHAR,
            'causa_nao_conversao' => 'fora_de_perfil',
            'data_decisao'        => '2026-12-01',
        ]);

        $this->recusada(ProspeccaoRecusada::DECISAO_COM_PENDENCIAS);

        $this->gravarNaProspeccao($this->id, ['justificativa_aderencia' => 'Encaminhada a outro instituto fictício']);
        self::assertTrue(self::prospeccoes()->decidirAderencia($this->id, ''));
        self::assertSame(Etapas::NAO_ADERENTE, $this->statusDe($this->id));
    }

    #[Test]
    #[TestDox('RN-73: o histórico que não grava desfaz a transição da decisão; a prospecção fica na Triagem')]
    public function historicoQueFalhaDesfaz(): void
    {
        $this->gravarNaProspeccao($this->id, [
            'decisao_aderencia'   => Decisao::FORA,
            'causa_nao_conversao' => 'fora_de_perfil',
            'data_decisao'        => '2026-12-01',
        ]);
        // Esconde a tabela do histórico atrás de uma temporária que recusa a linha, sem confirmar a transação.
        $this->db->setQuery('CREATE TEMPORARY TABLE ' . self::HISTORICO . ' (id INT)')->execute();

        try {
            $this->recusada(ProspeccaoRecusada::DECISAO_COM_PENDENCIAS);
        } finally {
            $this->db->setQuery('DROP TEMPORARY TABLE ' . self::HISTORICO)->execute();
        }

        self::assertSame(0, $this->historico($this->id));
    }

    #[Test]
    #[TestDox('RN-72: fora da Triagem a decisão trocada é recusada; a mesma decisão não muda nada')]
    public function decisaoForaDaTriagem(): void
    {
        $this->gravarNaProspeccao($this->id, [
            'decisao_aderencia'   => Decisao::FORA,
            'causa_nao_conversao' => 'fora_de_perfil',
            'data_decisao'        => '2026-12-01',
        ]);
        self::prospeccoes()->decidirAderencia($this->id, '');

        self::assertFalse(self::prospeccoes()->decidirAderencia($this->id, Decisao::FORA));
        $this->recusada(ProspeccaoRecusada::DECISAO_FORA_DA_TRIAGEM, Etapas::NAO_ADERENTE);
    }

    private function mudar(string $para): void
    {
        self::prospeccoes()->casos()->mudarDeStatus()
            ->executar($this->id, $this->transicao(Etapas::TRIAGEM, $para), self::admin());
    }

    private function recusada(string $codigo, string $status = Etapas::TRIAGEM): void
    {
        try {
            self::prospeccoes()->decidirAderencia($this->id, '');
            self::fail('A decisão passou');
        } catch (ProspeccaoRecusada $e) {
            self::assertSame($codigo, $e->codigo);
        }

        self::assertSame($status, $this->statusDe($this->id));
    }
}
