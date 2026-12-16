<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Contextos;
use Prometheus\Component\Demandas\Administrator\Aplicacao\NovaDemanda;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Extension\DemandasComponent;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;

/**
 * O registro da demanda no banco: a demanda e a prospecção em Triagem numa transação só, com o Líder escolhido, e o
 * questionário respondido com os pontos de cada item copiados da versão (RF-DEM-001, RF-DEM-009, RF-DEM-013,
 * RF-PRO-001, RN-02, RN-60; 3.14).
 */
final class DemandasTest extends TesteComBanco
{
    use EntradaFicticia;

    private const DEMANDAS = '#__prometheus_demandas_demanda';
    private const ITENS    = '#__prometheus_demandas_resposta_item';

    private int $empresa;

    private int $lider;

    protected function setUp(): void
    {
        parent::setUp();
        self::ligarPlugins();
        $this->empresa = $this->empresa('11444777000161', 'Empresa Fictícia da Demanda');
        $this->lider   = $this->colaborador('Líder Escolhido Fictício', 'scf');
    }

    #[Test]
    #[TestDox('RF-PRO-001, RN-02: quem não tem colaborador escolhe o Líder; demanda e prospecção gravam juntas')]
    public function registraComOLiderEscolhido(): void
    {
        $id = $this->registrar(new NovaDemanda($this->empresa, 'porta_1'), $this->lider);

        $prospeccao = self::prospeccoes()->prospeccao($id);
        self::assertSame([Etapas::TRIAGEM, $this->lider, $this->empresa], [
            $prospeccao['status'] ?? null, $prospeccao['liderId'] ?? null, $prospeccao['empresaId'] ?? null,
        ]);
        $demanda = (int) $this->linha(self::PROSPECCOES, $id)['demanda_id'];
        self::assertSame('porta_1', $this->linha(self::DEMANDAS, $demanda)['porta_entrada']);
        self::assertSame('criacao', $this->eventos(Contextos::DEMANDA, $demanda)[0]->acao);
    }

    #[Test]
    #[TestDox('RN-02: quem tem colaborador ativo é o Líder e não escolhe outro; a recusa não grava nada')]
    public function liderIndevido(): void
    {
        $this->colaborador('Conta Ligada Fictícia', 'iac', self::admin());

        try {
            $this->registrar(new NovaDemanda($this->empresa, 'porta_1'), $this->lider);
            self::fail('Aceitou outro Líder de quem tem colaborador');
        } catch (DemandaRecusada $e) {
            self::assertSame(DemandaRecusada::LIDER_INDEVIDO, $e->codigo);
        }

        self::assertSame(0, $this->contar(self::DEMANDAS, 'empresa_id = ' . $this->empresa));
        self::assertSame(0, $this->contar(self::PROSPECCOES, 'empresa_id = ' . $this->empresa));
    }

    #[Test]
    #[TestDox('RF-DEM-013, RN-60: cada item da resposta grava os pontos que a opção deu a cada dimensão')]
    public function pontosPorItem(): void
    {
        $nova           = new NovaDemanda($this->empresa, 'porta_1');
        $nova->versao   = $this->versaoEmUso();
        $nova->escolhas = array_fill(0, 16, 0);

        $id = $this->registrar($nova, $this->lider);

        $itens = $this->db->setQuery(
            'SELECT i.ordem, i.pontos_aderencia, i.pontos_area, i.pontos_natureza FROM ' . self::ITENS . ' i
                JOIN #__prometheus_demandas_resposta r ON r.id = i.resposta_id
                WHERE r.prospeccao_id = ' . $id . ' ORDER BY i.ordem'
        )->loadAssocList('ordem');

        self::assertCount(16, $itens);
        self::assertSame(['dentro_do_perfil=1', 'scf=10', ''], array_values(\array_slice($itens[1], 1)));
        self::assertSame(['dentro_do_perfil=1', '', 'pdi=10'], array_values(\array_slice($itens[3], 1)));
        self::assertSame(['', '', ''], array_values(\array_slice($itens[4], 1)), 'O TRL não dá pontos');

        $linha = $this->linha(self::PROSPECCOES, $id);
        self::assertSame(['dentro_do_perfil', 'scf', 'pdi'], [
            $linha['resultado_aderencia'], $linha['area'], $linha['natureza'],
        ]);
    }

    #[Test]
    #[TestDox('RF-DEM-009: o questionário incompleto no registro é recusado, e nem a demanda grava')]
    public function questionarioIncompleto(): void
    {
        $nova           = new NovaDemanda($this->empresa, 'porta_1');
        $nova->versao   = $this->versaoEmUso();
        $nova->escolhas = [0 => 0];

        try {
            $this->registrar($nova, $this->lider);
            self::fail('Gravou o questionário incompleto');
        } catch (DemandaRecusada $e) {
            self::assertSame(DemandaRecusada::FALTA_RESPOSTA, $e->codigo);
            self::assertSame(0, $this->contar(self::DEMANDAS, 'empresa_id = ' . $this->empresa));
            self::assertSame(0, $this->contar(self::PROSPECCOES, 'empresa_id = ' . $this->empresa));
        }
    }

    private function registrar(NovaDemanda $nova, int $lider): int
    {
        return self::componente(DemandasComponent::class)->casos()->registrarDemanda()
            ->executar($nova, self::admin(), $lider);
    }

    private function versaoEmUso(): int
    {
        return (int) $this->db->setQuery(
            "SELECT id FROM #__prometheus_demandas_questionario_versao WHERE situacao = 'publicada'"
        )->loadResult();
    }
}
