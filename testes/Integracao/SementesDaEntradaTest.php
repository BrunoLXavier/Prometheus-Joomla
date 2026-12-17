<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Campo\OrdemPorRotulo;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\DecisaoDaCoordenacao as Decisao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;

/**
 * O que a instalação da rodada 3a e do acabamento deixa no banco: o questionário versão 2, o fluxo "Prospecção" do
 * com_workflow, os requisitos das transições, os valores protegidos, os tipos dos parâmetros e os modelos de e-mail
 * (RF-DEM-008, RF-PRO-002, RN-71, RD-19, RF-REG-005, RF-DEL-008); e a ordem das listas pelo rótulo (RI-06, M1).
 */
final class SementesDaEntradaTest extends TesteComBanco
{
    /** O que toda saída sem conversão pede (RN-21, decisão 3A). */
    private const SEM_CONVERSAO = ['causa_principal', 'data_da_decisao'];

    /** Transição do quadro ("de>para") => os requisitos, na ordem da semente. */
    private const REQUISITOS = [
        'triagem>apresentacao'               => ['empresa_porte_uf', 'ponto_focal_da_empresa',
            'questionario_respondido', 'area_e_natureza', 'decisao_da_coordenacao', 'lider_com_delegacao_aceita'],
        'triagem>nao_aderente'               => ['encaminhamento_na_justificativa', 'causa_principal',
            'data_da_decisao'],
        'triagem>desistencia'                => self::SEM_CONVERSAO,
        'apresentacao>desistencia'           => self::SEM_CONVERSAO,
        'demandas_identificadas>recusada'    => self::SEM_CONVERSAO,
        'demandas_identificadas>desistencia' => self::SEM_CONVERSAO,
        'definir_fomento>desistencia'        => self::SEM_CONVERSAO,
        'proposta_em_elaboracao>desistencia' => self::SEM_CONVERSAO,
        'em_avaliacao>recusada'              => self::SEM_CONVERSAO,
        'em_avaliacao>desistencia'           => self::SEM_CONVERSAO,
        'apresentacao>demandas_identificadas' => ['apresentacao_registrada', 'pasta_e_canal', 'lider_designado',
            'temperatura_calculada', 'resumo_a_empresa', 'visita_e_ambientes'],
        'demandas_identificadas>definir_fomento' => ['estimativa_rapida', 'data_apresentacao_formal',
            'justificativa_estrategica', 'valor_da_prospeccao'],
        'definir_fomento>proposta_em_elaboracao' => ['contratacao_definida', 'papel_de_cada_empresa',
            'valor_por_fonte'],
        'proposta_em_elaboracao>em_avaliacao'    => ['prazo_em_meses', 'bolsistas_previstos', 'potencial_de_pi',
            'registro_nos_sistemas', 'clausula_de_pi'],
        'em_avaliacao>aceita'                    => ['valor_final', 'evidencia_do_aceite', 'data_da_decisao',
            'valor_por_fonte'],
    ];

    #[Test]
    #[TestDox('RF-DEM-008: o questionário de qualificação vem na versão 2, publicada, com 16 perguntas')]
    public function questionarioVersao2(): void
    {
        $versao = $this->db->setQuery(
            'SELECT id, numero, situacao FROM #__prometheus_demandas_questionario_versao'
        )->loadAssocList();

        self::assertCount(1, $versao);
        self::assertSame(['2', 'publicada'], [(string) $versao[0]['numero'], $versao[0]['situacao']]);
        self::assertSame(16, $this->contar('#__prometheus_demandas_pergunta', 'versao_id = ' . $versao[0]['id']));
        self::assertSame(0, $this->contar(
            '#__prometheus_demandas_pergunta',
            '(SELECT COUNT(*) FROM #__prometheus_demandas_opcao o WHERE o.pergunta_id = '
            . $this->db->quoteName('#__prometheus_demandas_pergunta.id') . ') < 2'
        ));
    }

    #[Test]
    #[TestDox('RF-PRO-002, RN-71: o fluxo tem um estágio por status e as transições do quadro com os requisitos')]
    public function fluxoERequisitos(): void
    {
        $estagios = $this->db->setQuery('SELECT status FROM #__prometheus_prospeccoes_estagio')->loadColumn();
        sort($estagios);
        $status = Etapas::STATUS;
        sort($status);
        self::assertSame($status, $estagios);

        $requisitos = $this->db->setQuery(
            "SELECT CONCAT(de.status, '>', para.status) transicao, r.codigo
                FROM #__prometheus_regras_requisito_transicao r
                JOIN #__workflow_transitions t ON t.id = r.transicao_id
                JOIN #__prometheus_prospeccoes_estagio de ON de.estagio_id = t.from_stage_id
                JOIN #__prometheus_prospeccoes_estagio para ON para.estagio_id = t.to_stage_id
                WHERE r.situacao = 'ativo' ORDER BY r.id"
        )->loadAssocList();
        $porTransicao = [];

        foreach ($requisitos as $linha) {
            $porTransicao[$linha['transicao']][] = $linha['codigo'];
        }

        ksort($porTransicao);
        $esperado = self::REQUISITOS;
        ksort($esperado);
        self::assertSame($esperado, $porTransicao);
    }

    #[Test]
    #[TestDox('RD-19, RF-REG-005: as decisões da Coordenação são protegidas; os parâmetros com formato, tipados')]
    public function protegidosETipos(): void
    {
        $protegidos = $this->db->setQuery(
            "SELECT v.codigo, v.protegido FROM #__prometheus_configuracao_dominio_valor v
                JOIN #__prometheus_configuracao_dominio d ON d.id = v.dominio_id
                WHERE d.codigo = 'decisao_coordenacao' ORDER BY v.codigo"
        )->loadAssocList('codigo', 'protegido');
        $codigos    = Decisao::CODIGOS;
        sort($codigos);

        self::assertSame(array_fill_keys($codigos, 1), array_map('intval', $protegidos));
        self::assertSame([
            'cotacao.ptax_url'            => 'url_https',
            'temperatura.fator_tempo'     => 'faixas',
            'temperatura.minimo_quente'   => 'limitado',
            'temperatura.pontos_resposta' => 'por_codigo',
        ], $this->db->setQuery(
            "SELECT codigo, tipo FROM #__prometheus_regras_parametro
                WHERE codigo IN ('cotacao.ptax_url', 'temperatura.fator_tempo', 'temperatura.minimo_quente',
                'temperatura.pontos_resposta') ORDER BY codigo"
        )->loadAssocList('codigo', 'tipo'));
    }

    #[Test]
    #[TestDox('RF-DEL-008: os modelos de e-mail da delegação, com o do cancelamento automático, estão no com_mails')]
    public function modelosDeEmail(): void
    {
        self::assertSame([
            'com_prometheus_delegacao.cancelada',
            'com_prometheus_delegacao.cancelada_automatica',
            'com_prometheus_delegacao.recebida',
            'com_prometheus_delegacao.recusada',
        ], $this->db->setQuery(
            "SELECT template_id FROM #__mail_templates WHERE extension = 'com_prometheus_delegacao'
                AND language = '' ORDER BY template_id"
        )->loadColumn());
    }

    #[Test]
    #[TestDox('RI-06: a coluna de domínio ordena pelo rótulo no idioma de quem vê, não pelo código nem pela ordem')]
    public function ordemDosRotulos(): void
    {
        $fonte = Fontes::dosCampos();

        self::assertNotNull($fonte);
        self::assertSame(['iac', 'ms', 'scf'], $fonte->ordemDosRotulos('area', 'pt-BR'));
        self::assertSame(['scf', 'iac', 'ms'], $fonte->ordemDosRotulos('area', 'en-US'));

        $expressao = OrdemPorRotulo::expressao('area', 'area');
        $codigos   = implode(', ', array_map([$this->db, 'quote'], $fonte->ordemDosRotulos('area')));
        self::assertSame('FIELD(' . $this->db->quoteName('area') . ', ' . $codigos . ')', $expressao);
        self::assertSame($this->db->quoteName('area'), OrdemPorRotulo::expressao('area', 'dominio_que_nao_existe'));

        $ordenados = $this->db->setQuery(
            "SELECT area FROM (SELECT 'scf' area UNION SELECT 'ms' UNION SELECT 'iac') a ORDER BY " . $expressao
        )->loadColumn();
        self::assertSame($fonte->ordemDosRotulos('area'), $ordenados);
    }
}
