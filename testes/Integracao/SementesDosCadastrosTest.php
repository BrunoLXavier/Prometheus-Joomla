<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;

/**
 * O que a instalação do pkg_prometheus 1.1.0 deixou para os Cadastros: tabelas, domínios, parâmetros, divisões da
 * CNAE, filas e a ACL (especificação da entrega 2, "Domínios" e "Parâmetros semeados").
 */
final class SementesDosCadastrosTest extends TesteComBanco
{
    /** Domínio => [valores, protegidos] semeados pelos Cadastros (RD-19, manual 7.4.1). */
    private const DOMINIOS = [
        'tipo_empresa'          => [6, 0],
        'porte'                 => [2, 2],
        'fonte_porte'           => [2, 0],
        'origem_contrato'       => [2, 0],
        'natureza_servico'      => [3, 3],
        'uf'                    => [27, 0],
        'segmento_cnae'         => [21, 0],
        'cnae_subclasse'        => [1332, 0],
        'finalidade_tratamento' => [2, 0],
        'area'                  => [3, 3],
        'trilha'                => [2, 0],
    ];

    private const COMPONENTES = ['com_prometheus_empresas', 'com_prometheus_contatos', 'com_prometheus_colaboradores'];

    #[Test]
    #[TestDox('RD-19: a semente traz cada domínio dos Cadastros com os valores e os protegidos da especificação')]
    public function dominios(): void
    {
        foreach (self::DOMINIOS as $dominio => $esperado) {
            $linha = $this->db->setQuery(
                'SELECT COUNT(v.id) AS valores, COALESCE(SUM(v.protegido), 0) AS protegidos'
                . ' FROM #__prometheus_configuracao_dominio d'
                . ' JOIN #__prometheus_configuracao_dominio_valor v ON v.dominio_id = d.id'
                . " WHERE v.situacao = 'ativo' AND d.codigo = " . $this->db->quote($dominio)
            )->loadAssoc();

            self::assertSame($esperado, [(int) $linha['valores'], (int) $linha['protegidos']], $dominio);
        }
    }

    #[Test]
    #[TestDox('RF-ORG-007: a CNAE 2.3 vem com as 87 divisões, cada uma ligada à sua seção, de A a U')]
    public function divisoesDaCnae(): void
    {
        self::assertSame(87, $this->contar('#__prometheus_empresas_cnae_divisao'));
        self::assertSame(21, (int) $this->db->setQuery(
            'SELECT COUNT(DISTINCT secao) FROM #__prometheus_empresas_cnae_divisao'
        )->loadResult());
        self::assertSame('c', $this->db->setQuery(
            "SELECT secao FROM #__prometheus_empresas_cnae_divisao WHERE divisao = '10'"
        )->loadResult());
    }

    #[Test]
    #[TestDox('RN-25, RN-34 e RN-35: os parâmetros dos Cadastros vêm com 3 anos, 20 e 5, com vigência aberta')]
    public function parametros(): void
    {
        $regras = self::componente(RegrasComponent::class);

        self::assertSame('3', $regras->valor('cliente.anos_cliente_novo'));
        self::assertSame('20', $regras->valor('conducao.limite_por_lider'));
        self::assertSame('5', $regras->valor('execucao.limite_por_responsavel'));
    }

    #[Test]
    #[TestDox('RN-37: cada área semeada nasce com a fila de condução e a de execução, vazias e na versão 0')]
    public function filasDasAreas(): void
    {
        $filas = $this->db->setQuery(
            'SELECT CONCAT(area, ".", tipo) AS fila, versao FROM #__prometheus_colaboradores_fila ORDER BY area, tipo'
        )->loadAssocList('fila', 'versao');

        self::assertSame(
            ['iac.conducao', 'iac.execucao', 'ms.conducao', 'ms.execucao', 'scf.conducao', 'scf.execucao'],
            array_keys($filas)
        );
        self::assertSame([0], array_values(array_unique(array_map('intval', $filas))));
        self::assertSame(0, $this->contar('#__prometheus_colaboradores_fila_posicao'));
    }

    #[Test]
    #[TestDox('RF-ACL-001 e RD-04: exclusão definitiva, anonimização e conta de acesso só para o Administrador')]
    public function aclDosCadastros(): void
    {
        $administrador = (string) self::componente(ConfiguracaoComponent::class)->gruposDosPerfis()['administrador'];
        $acoes         = [
            'com_prometheus_empresas'      => ['prometheus.excluir_definitivo', 'core.admin'],
            'com_prometheus_contatos'      => ['prometheus.excluir_definitivo', 'prometheus.anonimizar', 'core.admin'],
            'com_prometheus_colaboradores' => ['prometheus.excluir_definitivo', 'prometheus.conta_ligar', 'core.admin'],
        ];

        foreach ($acoes as $componente => $doAdministrador) {
            $regras = json_decode((string) $this->db->setQuery(
                'SELECT rules FROM #__assets WHERE name = ' . $this->db->quote($componente)
            )->loadResult(), true);

            foreach ($doAdministrador as $acao) {
                self::assertSame([$administrador => 1], $regras[$acao] ?? null, $componente . ' ' . $acao);
            }
        }
    }

    #[Test]
    #[TestDox('RR-03: os componentes dos Cadastros entram no pacote, ligados, com as tabelas criadas')]
    public function componentesETabelas(): void
    {
        foreach (self::COMPONENTES as $componente) {
            self::assertSame(1, $this->contar(
                '#__extensions',
                "type = 'component' AND enabled = 1 AND element = " . $this->db->quote($componente)
            ), $componente);
        }

        $tabelas = $this->db->setQuery("SHOW TABLES LIKE '%prometheus\\_%'")->loadColumn();
        $prefixo = $this->db->getPrefix();

        $novas   = [
            'empresas_empresa', 'empresas_sigla_raiz', 'empresas_contrato_anterior', 'contatos_contato',
            'contatos_contato_empresa', 'colaboradores_colaborador', 'colaboradores_fila_posicao',
        ];

        foreach ($novas as $tabela) {
            self::assertContains($prefixo . 'prometheus_' . $tabela, $tabelas);
        }
    }
}
