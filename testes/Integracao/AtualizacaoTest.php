<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * A atualização do pacote anterior (1.2.0, o da AL_XAVIER antes do acabamento da 3a) para o atual, feita pelo
 * ferramentas/preparar-integracao.sh: compara o banco com a foto tirada antes dela (testes/Integracao/
 * versao-anterior.php), linha a linha pela chave primária. RR-03; escolha 13 da especificação do acabamento da 3a.
 */
final class AtualizacaoTest extends TestCase
{
    private const FOTO = '/tmp/prometheus-versao-anterior.json';

    private const USADO_EM = '.usado_em: Empresas e contratos anteriores (com_prometheus_empresas)'
        . ' → Empresas e contratos anteriores';

    /**
     * O que a atualização muda de propósito no dado já gravado (a semente, sem auditoria; AGENTS.md, seção 15): os
     * valores da decisão da Coordenação ficam protegidos (3.15), dois parâmetros ganham o tipo com formato (3.13) e o
     * "Usado em" dos domínios das Empresas perde o nome técnico do componente (1.3.3).
     */
    private const ALTERACOES = [
        'prometheus_configuracao_dominio#cnae_subclasse' . self::USADO_EM,
        'prometheus_configuracao_dominio#fonte_porte' . self::USADO_EM,
        'prometheus_configuracao_dominio#natureza_servico' . self::USADO_EM,
        'prometheus_configuracao_dominio#origem_contrato' . self::USADO_EM,
        'prometheus_configuracao_dominio#porte' . self::USADO_EM,
        'prometheus_configuracao_dominio#segmento_cnae' . self::USADO_EM,
        'prometheus_configuracao_dominio#tipo_empresa' . self::USADO_EM,
        'prometheus_configuracao_dominio#uf' . self::USADO_EM,
        'prometheus_configuracao_dominio_valor#encaminhar_ou_coexecutar.protegido: 0 → 1',
        'prometheus_configuracao_dominio_valor#fora_do_perfil.protegido: 0 → 1',
        'prometheus_configuracao_dominio_valor#seguir_com_a_prospeccao.protegido: 0 → 1',
        'prometheus_regras_parametro#cotacao.ptax_url.tipo: texto → url_https',
        'prometheus_regras_parametro#temperatura.minimo_quente.tipo: decimal → limitado',
    ];

    /** A gravação de protegido pela tabela do Joomla também carimba a modificação. */
    private const CARIMBOS = ['prometheus_configuracao_dominio_valor' => ['modified', 'modified_by']];

    /** As colunas que a atualização tira (a dispensa não se inativa nem tem check-out, 3.12). */
    private const REMOVIDAS = [
        'prometheus_regras_dispensa' => ['motivo_inativacao', 'checked_out', 'checked_out_time'],
    ];

    /** As colunas que a atualização acrescenta, nulas nas linhas antigas (3.14, decisão 6C, 3.21 a 3.25, 3.32, 3.51). */
    private const NOVAS = [
        'prometheus_delegacao_delegacao'        => ['motivo_da_troca'],
        'prometheus_demandas_resposta_item'     => ['pontos_aderencia', 'pontos_area', 'pontos_natureza'],
        'prometheus_prospeccoes_prospeccao'     => ['faixa_minima_valor', 'faixa_minima_moeda', 'faixa_minima_cotacao',
            'faixa_minima_data_cotacao', 'faixa_maxima_valor', 'faixa_maxima_moeda', 'faixa_maxima_cotacao',
            'faixa_maxima_data_cotacao', 'prazo_meses', 'data_apresentacao_formal', 'justificativa_estrategica',
            'faixa_avisada', 'contratacao', 'agente_dicap_id', 'potencial_pi', 'bolsistas_previstos', 'clausula_pi',
            'link_sistemas_corporativos', 'valor_final_valor', 'valor_final_moeda', 'valor_final_cotacao',
            'valor_final_data_cotacao', 'tipo_evidencia_aceite', 'evidencia_aceite', 'data_decisao',
            'licoes_aprendidas', 'causa_nao_conversao', 'data_assinatura', 'numero_contrato',
            'responsavel_execucao_id', 'data_delegacao_execucao', 'observacoes'],
        'prometheus_regras_parametro'           => ['renovacao_anual', 'unidade'],
        'prometheus_regras_requisito_transicao' => ['dispensavel_pela_trilha'],
    ];

    /** A unidade que a semente grava nos parâmetros de tempo que já existiam (3.51, decisão 8A), pelo código. */
    private const UNIDADE_PELA_SEMENTE = [
        'bloqueio.expira_minutos' => 'minutos', 'sessao.horas_maximas' => 'horas', 'sessao.minutos_aviso' => 'minutos',
        'privacidade.tentativas_minutos' => 'minutos', 'cliente.anos_cliente_novo' => 'anos',
        'trilha_simplificada.prazo_maximo_meses' => 'meses',
    ];

    /**
     * As colunas novas que entram com um padrão, e não nulas, nas linhas antigas (a marca da trilha, 3.20, e a da
     * renovação anual, 3.33).
     */
    private const PADRAO_DAS_NOVAS = [
        'prometheus_regras_parametro'           => ['renovacao_anual' => '0'],
        'prometheus_regras_requisito_transicao' => ['dispensavel_pela_trilha' => '0'],
    ];

    /** @var array{tabelas: array<string, array{chave: list<string>, colunas: list<string>, linhas: array<string, array<string, mixed>>}>, opcoes: array<string, mixed>, regras: array<string, mixed>} */
    private static array $foto;

    private DatabaseInterface $db;

    public static function setUpBeforeClass(): void
    {
        $arquivo = JPATH_ROOT . self::FOTO;

        if (!is_file($arquivo)) {
            self::fail(
                "Sem a foto da versão anterior ({$arquivo}): rode o preparar-integracao.sh com PACOTE_ANTERIOR."
            );
        }

        self::$foto = json_decode((string) file_get_contents($arquivo), true, 512, JSON_THROW_ON_ERROR);
    }

    protected function setUp(): void
    {
        $this->db = Factory::getContainer()->get(DatabaseInterface::class);
    }

    #[Test]
    #[TestDox('RR-03: a atualização mantém cada linha das tabelas do Prometheus; só muda o que a semente acerta')]
    public function naoPerdeDados(): void
    {
        self::assertGreaterThan(40, \count(self::$foto['tabelas']));
        $diferencas = [];

        foreach (self::$foto['tabelas'] as $tabela => $foto) {
            $atuais = $this->linhas($tabela, $foto['chave']);

            foreach ($foto['linhas'] as $chave => $linha) {
                self::assertArrayHasKey($chave, $atuais, "{$tabela} #{$chave} sumiu");
                $diferencas = [...$diferencas, ...$this->diferencas($tabela, $linha, $atuais[$chave])];
            }
        }

        sort($diferencas);
        self::assertSame(self::ALTERACOES, $diferencas);
    }

    #[Test]
    #[TestDox('RR-03: a rodada 3a gravada na versão anterior chega inteira (a chave composta não se perde na foto)')]
    public function dadosDaEntradaNaFoto(): void
    {
        $tabelas = self::$foto['tabelas'];

        foreach (
            ['prospeccoes_prospeccao', 'demandas_demanda', 'demandas_resposta', 'regras_dispensa',
            'delegacao_delegacao', 'delegacao_resposta', 'auditoria_status_historico'] as $tabela
        ) {
            self::assertCount(1, $tabelas['prometheus_' . $tabela]['linhas'], $tabela);
        }

        $areas = $tabelas['prometheus_colaboradores_colaborador_area'];
        self::assertCount(2, $tabelas['prometheus_demandas_resposta_item']['linhas']);
        self::assertSame(['colaborador_id', 'area'], $areas['chave']);
        self::assertCount(2, $areas['linhas']);
    }

    #[Test]
    #[TestDox('RR-03: as colunas que saem estavam vazias; as que entram ficam nulas ou no padrão nas linhas antigas')]
    public function colunasDaAtualizacao(): void
    {
        $removidas = [];
        $novas     = [];

        foreach (self::$foto['tabelas'] as $tabela => $foto) {
            $atuais = array_keys($this->db->getTableColumns('#__' . $tabela));

            if ($fora = array_values(array_diff($foto['colunas'], $atuais))) {
                $removidas[$tabela] = $fora;
                self::assertSame([null], array_unique(array_merge(...array_map(
                    fn (array $l) => array_values(array_intersect_key($l, array_flip($fora))),
                    $foto['linhas']
                ))), $tabela);
            }

            if ($dentro = array_values(array_diff($atuais, $foto['colunas']))) {
                $novas[$tabela] = $dentro;
                $this->nulasNasLinhasAntigas($tabela, $foto, $dentro);
            }
        }

        self::assertSame(self::REMOVIDAS, $removidas);
        self::assertSame(self::NOVAS, $novas);
    }

    #[Test]
    #[TestDox('RR-03, RN-39, RF-DEL-008: a semente da atualização traz os requisitos novos e o e-mail do cancelamento')]
    public function sementeDaAtualizacao(): void
    {
        $requisitos = $this->db->setQuery(
            "SELECT codigo, componente FROM #__prometheus_regras_requisito_transicao
                WHERE codigo IN ('resumo_a_empresa', 'encaminhamento_na_justificativa') ORDER BY codigo"
        )->loadAssocList('codigo', 'componente');

        self::assertSame([
            'encaminhamento_na_justificativa' => 'com_prometheus_prospeccoes',
            'resumo_a_empresa'                => 'com_prometheus_prospeccoes',
        ], $requisitos);
        self::assertSame(1, (int) $this->db->setQuery(
            "SELECT COUNT(*) FROM #__mail_templates WHERE template_id = 'com_prometheus_delegacao.cancelada_automatica'"
        )->loadResult());
    }

    #[Test]
    #[TestDox('RR-03: o dado gravado na versão anterior, com a trilha, continua depois da atualização')]
    public function dadoDaVersaoAnterior(): void
    {
        $cotacao = $this->db->setQuery(
            "SELECT valor, fonte FROM #__prometheus_configuracao_cotacao WHERE moeda = 'EUR' AND data = '2020-01-02'"
        )->loadAssoc();

        self::assertSame(['valor' => '6.12345678', 'fonte' => 'Teste da atualização'], $cotacao);
    }

    #[Test]
    #[TestDox('RR-03: as Opções e as permissões da Base, inclusive a mudada pelo Administrador, ficam como estavam')]
    public function naoPerdeOpcoes(): void
    {
        foreach (self::$foto['opcoes'] as $componente => $opcoes) {
            $elemento = $this->db->quote($componente);
            $atuais   = json_decode((string) $this->db->setQuery(
                "SELECT params FROM #__extensions WHERE type = 'component' AND element = " . $elemento
            )->loadResult(), true);
            $mantidas = array_intersect_key((array) $atuais, (array) $opcoes);

            // A ordem das chaves no JSON não importa: a reinstalação (ReinstalacaoTest) a muda.
            ksort($opcoes);
            ksort($mantidas);
            self::assertSame($opcoes, $mantidas, $componente);
        }

        foreach (self::$foto['regras'] as $componente => $regras) {
            $atuais = json_decode((string) $this->db->setQuery(
                'SELECT rules FROM #__assets WHERE name = ' . $this->db->quote($componente)
            )->loadResult(), true);

            foreach ($regras as $acao => $grupos) {
                self::assertSame($grupos, $atuais[$acao] ?? null, "{$componente} {$acao}");
            }
        }

        $coordenacao = (string) self::$foto['opcoes']['com_prometheus_configuracao']['grupo_coordenacao'];
        self::assertSame(0, self::$foto['regras']['com_prometheus_configuracao']['core.manage'][$coordenacao]);
    }

    /**
     * @param   array<string, mixed>  $antes
     * @param   array<string, mixed>  $depois
     *
     * @return  list<string>  "tabela#rótulo.coluna: antes → depois", nas colunas que ficaram; o rótulo é o código da
     *                        linha, se ela tem, ou a chave.
     */
    private function diferencas(string $tabela, array $antes, array $depois): array
    {
        $rotulo     = (string) ($antes['codigo'] ?? implode('|', \array_slice($antes, 0, 1)));
        $diferencas = [];

        foreach (array_intersect_key($antes, $depois) as $coluna => $valor) {
            if ($valor !== $depois[$coluna] && !\in_array($coluna, self::CARIMBOS[$tabela] ?? [], true)) {
                $diferencas[] = "{$tabela}#{$rotulo}.{$coluna}: {$valor} → {$depois[$coluna]}";
            }
        }

        return $diferencas;
    }

    /**
     * @param   array{chave: list<string>, colunas: list<string>, linhas: array<string, array<string, mixed>>}  $foto
     * @param   list<string>  $colunas
     */
    private function nulasNasLinhasAntigas(string $tabela, array $foto, array $colunas): void
    {
        $atuais = $this->linhas($tabela, $foto['chave']);

        foreach (array_keys($foto['linhas']) as $chave) {
            foreach ($colunas as $coluna) {
                self::assertSame(
                    $this->valorDaNova($tabela, $coluna, $foto['linhas'][$chave]),
                    $atuais[$chave][$coluna],
                    "{$tabela} #{$chave} {$coluna}"
                );
            }
        }
    }

    /** @param   array<string, mixed>  $linha  A linha antiga, como na foto. */
    private function valorDaNova(string $tabela, string $coluna, array $linha): ?string
    {
        return $tabela === 'prometheus_regras_parametro' && $coluna === 'unidade'
            ? self::UNIDADE_PELA_SEMENTE[$linha['codigo']] ?? null
            : self::PADRAO_DAS_NOVAS[$tabela][$coluna] ?? null;
    }

    /**
     * @param   list<string>  $chave  Colunas da chave primária, como na foto.
     *
     * @return  array<string, array<string, mixed>>  Linha pela chave primária (as colunas juntas por "|"), como a foto.
     */
    private function linhas(string $tabela, array $chave): array
    {
        $linhas = [];

        foreach ($this->db->setQuery('SELECT * FROM ' . $this->db->quoteName('#__' . $tabela))->loadAssocList() as $l) {
            $texto                = array_map(fn ($v) => $v === null ? null : (string) $v, $l);
            $linhas[implode('|', array_map(fn ($c) => $texto[$c], $chave))] = $texto;
        }

        return $linhas;
    }
}
