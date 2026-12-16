<?php

// Roda pelo ferramentas/preparar-integracao.sh, entre a instalação do pacote anterior e a do atual.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Prepara o teste da atualização (AtualizacaoTest, RR-03): sobre o pacote anterior (1.2.0) recém-instalado, grava
 * dados como a equipe os teria (uma cotação com a trilha, uma demanda com a prospecção, o questionário respondido, a
 * dispensa, a delegação aceita e o histórico de status) e muda uma permissão das Opções da Base, como o Administrador
 * faria. Depois guarda a foto das tabelas do Prometheus (colunas, chave primária e linhas por chave), das Opções e das
 * permissões da Base no arquivo que o teste compara depois da atualização. Dados fictícios.
 * Uso: php versao-anterior.php <host> <senha do root> <banco> <arquivo>
 */

declare(strict_types=1);

const PREFIXO = 'jos_';
const BASE    = [
    'com_prometheus_configuracao', 'com_prometheus_regras', 'com_prometheus_auditoria', 'com_prometheus_termos',
];

/**
 * @param  array<string, mixed>  $linha  Coluna => valor; null vira NULL.
 */
function inserir(mysqli $db, string $tabela, array $linha): int
{
    $valores = array_map(fn ($v) => $v === null ? 'NULL' : "'" . $db->real_escape_string((string) $v) . "'", $linha);
    $db->query('INSERT INTO ' . PREFIXO . $tabela . ' (`' . implode('`, `', array_keys($linha)) . '`) VALUES ('
        . implode(', ', $valores) . ')');

    return (int) $db->insert_id;
}

function valor(mysqli $db, string $sql): string
{
    return (string) $db->query($sql)->fetch_row()[0];
}

// Um dado da Base com a trilha e uma permissão negada a um grupo a que o pacote a concede (a Coordenação na
// Configuração): a atualização não pode apagar o dado nem devolver a permissão.
function gravarDaBase(mysqli $db): void
{
    $agora   = gmdate('Y-m-d H:i:s');
    $cotacao = inserir($db, 'prometheus_configuracao_cotacao', ['moeda' => 'EUR', 'data' => '2020-01-02',
        'valor' => '6.12345678', 'fonte' => 'Teste da atualização', 'created' => $agora, 'modified' => $agora]);
    inserir($db, 'prometheus_auditoria_evento', ['contexto' => 'com_prometheus_configuracao.cotacao',
        'registro_id' => $cotacao, 'acao' => 'criacao', 'usuario_id' => 0, 'antes' => '[]',
        'depois' => '{"fonte":"Teste da atualização"}', 'criado' => $agora]);

    $ativo  = $db->query('SELECT id, rules FROM ' . PREFIXO . "assets WHERE name = 'com_prometheus_configuracao'")
        ->fetch_assoc();
    $regras = json_decode((string) $ativo['rules'], true);
    $opcoes = json_decode(valor($db, 'SELECT params FROM ' . PREFIXO
        . "extensions WHERE element = 'com_prometheus_configuracao'"), true);
    $regras['core.manage'][(string) $opcoes['grupo_coordenacao']] = 0;
    $comando = $db->prepare('UPDATE ' . PREFIXO . 'assets SET rules = ? WHERE id = ?');
    $json    = (string) json_encode($regras);
    $comando->bind_param('si', $json, $ativo['id']);
    $comando->execute();
}

// A entrada da rodada 3a: empresa, Líder com duas áreas (a chave composta), demanda e prospecção.
function gravarDaEntrada(mysqli $db): int
{
    $agora   = gmdate('Y-m-d H:i:s');
    $empresa = inserir($db, 'prometheus_empresas_empresa', ['cnpj' => '99888777000100', 'raiz' => '99888777',
        'ordem' => '0001', 'razao_social' => 'Empresa Fictícia da Atualização', 'tipo' => 'empresa_privada',
        'porte' => 'pme', 'fonte_porte' => 'dado_publico', 'uf' => 'rj', 'created' => $agora, 'modified' => $agora]);
    $lider   = inserir($db, 'prometheus_colaboradores_colaborador', ['nome' => 'Líder Fictício',
        'apto_conduzir' => 1, 'created' => $agora, 'modified' => $agora]);

    foreach (['scf' => 1, 'iac' => 0] as $area => $principal) {
        inserir($db, 'prometheus_colaboradores_colaborador_area', ['colaborador_id' => $lider, 'area' => $area,
            'principal' => $principal]);
    }

    $demanda = inserir($db, 'prometheus_demandas_demanda', ['empresa_id' => $empresa, 'porta_entrada' => 'porta_1',
        'descricao' => 'Demanda fictícia da atualização', 'created' => $agora]);

    return inserir($db, 'prometheus_prospeccoes_prospeccao', ['codigo' => 'P-2026-0001', 'numero_cliente' => 1,
        'ano' => 2026, 'data_abertura' => '2026-12-10', 'empresa_id' => $empresa, 'porta_entrada' => 'porta_1',
        'lider_id' => $lider, 'demanda_id' => $demanda, 'area' => 'scf', 'resultado_aderencia' => 'dentro_do_perfil',
        'decisao_aderencia' => 'seguir_com_a_prospeccao', 'created' => $agora, 'modified' => $agora]);
}

// O que a prospecção juntou na 3a: o questionário respondido, a dispensa, a delegação aceita e o status.
function gravarDaProspeccao(mysqli $db, int $prospeccao): void
{
    $agora    = gmdate('Y-m-d H:i:s');
    $versao   = (int) valor($db, 'SELECT id FROM ' . PREFIXO . "prometheus_demandas_questionario_versao
        WHERE situacao = 'publicada'");
    $resposta = inserir($db, 'prometheus_demandas_resposta', ['prospeccao_id' => $prospeccao, 'versao_id' => $versao,
        'versao_numero' => 2, 'resultado_aderencia' => 'dentro_do_perfil', 'area' => 'scf', 'created' => $agora]);

    foreach ([1 => 'Opção fictícia A', 2 => 'Opção fictícia B'] as $ordem => $opcao) {
        inserir($db, 'prometheus_demandas_resposta_item', ['resposta_id' => $resposta, 'ordem' => $ordem,
            'enunciado' => 'Pergunta fictícia ' . $ordem, 'opcao' => $opcao]);
    }

    $requisito = (int) valor($db, 'SELECT id FROM ' . PREFIXO
        . "prometheus_regras_requisito_transicao WHERE codigo = 'pasta_e_canal'");
    inserir($db, 'prometheus_regras_dispensa', ['requisito_id' => $requisito,
        'contexto' => 'com_prometheus_prospeccoes.prospeccao', 'registro_id' => $prospeccao,
        'motivo' => 'Dispensa fictícia', 'situacao' => 'ativa', 'concedida_por' => 0, 'concedida_em' => $agora,
        'created' => $agora, 'modified' => $agora]);

    $lider     = (int) valor($db, 'SELECT lider_id FROM ' . PREFIXO . "prometheus_prospeccoes_prospeccao
        WHERE id = {$prospeccao}");
    $delegacao = inserir($db, 'prometheus_delegacao_delegacao', ['prospeccao_id' => $prospeccao,
        'colaborador_id' => $lider, 'area' => 'scf', 'situacao' => 'aceita', 'origem' => 'delegacao',
        'delegado_por' => 0, 'delegado_em' => $agora]);
    inserir($db, 'prometheus_delegacao_resposta', ['delegacao_id' => $delegacao, 'situacao' => 'aceita',
        'respondida_por' => 0, 'respondida_em' => $agora]);
    inserir($db, 'prometheus_auditoria_status_historico', ['contexto' => 'com_prometheus_prospeccoes.prospeccao',
        'registro_id' => $prospeccao, 'transicao_id' => 0, 'para_estagio_id' => 1, 'criado' => $agora]);
}

/**
 * @return  array{chave: list<string>, colunas: list<string>, linhas: array<string, array<string, mixed>>}  As linhas
 *          pela chave primária inteira (as colunas dela juntas por "|"), para a chave composta não sobrescrever.
 */
function fotoDaTabela(mysqli $db, string $tabela): array
{
    $chave   = array_column($db->query('SHOW KEYS FROM `' . $tabela . "` WHERE Key_name = 'PRIMARY'")
        ->fetch_all(MYSQLI_ASSOC), 'Column_name');
    $colunas = array_column($db->query('SHOW COLUMNS FROM `' . $tabela . '`')->fetch_all(MYSQLI_ASSOC), 'Field');
    $linhas  = [];

    foreach ($db->query('SELECT * FROM `' . $tabela . '`')->fetch_all(MYSQLI_ASSOC) as $linha) {
        $linhas[implode('|', array_map(fn ($c) => $linha[$c], $chave))] = $linha;
    }

    return ['chave' => $chave, 'colunas' => $colunas, 'linhas' => $linhas];
}

/**
 * @return  array<string, mixed>
 */
function foto(mysqli $db): array
{
    $foto = ['tabelas' => [], 'opcoes' => [], 'regras' => []];

    foreach ($db->query("SHOW TABLES LIKE '" . PREFIXO . "prometheus\\_%'")->fetch_all() as [$tabela]) {
        $foto['tabelas'][substr($tabela, \strlen(PREFIXO))] = fotoDaTabela($db, $tabela);
    }

    foreach (BASE as $componente) {
        $nome                        = $db->real_escape_string($componente);
        $foto['opcoes'][$componente] = json_decode(valor($db, 'SELECT params FROM ' . PREFIXO
            . "extensions WHERE type = 'component' AND element = '{$nome}'"), true);
        $foto['regras'][$componente] = json_decode(valor($db, 'SELECT rules FROM ' . PREFIXO
            . "assets WHERE name = '{$nome}'"), true);
    }

    return $foto;
}

[, $host, $senha, $banco, $arquivo] = $argv + array_fill(0, 5, '');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli($host, 'root', $senha, $banco);
$db->set_charset('utf8mb4');

gravarDaBase($db);
gravarDaProspeccao($db, gravarDaEntrada($db));
$foto = foto($db);

file_put_contents($arquivo, json_encode($foto, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo 'Versão anterior: ', \count($foto['tabelas']), " tabelas do Prometheus fotografadas em {$arquivo}.\n";
