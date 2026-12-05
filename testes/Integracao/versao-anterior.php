<?php

// Roda pelo ferramentas/preparar-integracao.sh, entre a instalação do pacote anterior e a do atual.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Prepara o teste da atualização (AtualizacaoTest, RR-03; ponto de atenção 6 do plano da entrega 2): sobre o pacote
 * anterior recém-instalado, grava um dado e muda uma permissão das Opções da Base, como o Administrador faria, e
 * guarda a foto das tabelas do Prometheus, das Opções e das permissões da Base no arquivo que o teste compara
 * depois da atualização. Dados fictícios. Uso: php versao-anterior.php <host> <senha do root> <banco> <arquivo>
 */

declare(strict_types=1);

[, $host, $senha, $banco, $arquivo] = $argv + array_fill(0, 5, '');
$db = new mysqli($host, 'root', $senha, $banco);
$db->set_charset('utf8mb4');

const PREFIXO = 'jos_';
const BASE    = [
    'com_prometheus_configuracao', 'com_prometheus_regras', 'com_prometheus_auditoria', 'com_prometheus_termos',
];

// Um dado da Base com a trilha e uma permissão negada a um grupo a que o pacote a concede (a Coordenação na
// Configuração): a atualização não pode apagar o dado nem devolver a permissão.
$db->query('INSERT INTO ' . PREFIXO . "prometheus_configuracao_cotacao (moeda, data, valor, fonte, created, modified)
    VALUES ('EUR', '2020-01-02', 6.12345678, 'Teste da atualização', UTC_TIMESTAMP(), UTC_TIMESTAMP())");
$db->query('INSERT INTO ' . PREFIXO . "prometheus_auditoria_evento (contexto, registro_id, acao, usuario_id, antes,
    depois, criado) VALUES ('com_prometheus_configuracao.cotacao', " . $db->insert_id . ", 'criacao', 0, '[]',
    '{\"fonte\":\"Teste da atualização\"}', UTC_TIMESTAMP())");

$ativo  = $db->query('SELECT id, rules FROM ' . PREFIXO . "assets WHERE name = 'com_prometheus_configuracao'")
    ->fetch_assoc();
$regras = json_decode((string) $ativo['rules'], true);
$opcoes = json_decode((string) $db->query('SELECT params FROM ' . PREFIXO
    . "extensions WHERE element = 'com_prometheus_configuracao'")->fetch_row()[0], true);
$grupo  = (string) $opcoes['grupo_coordenacao'];
$regras['core.manage'][$grupo] = 0;
$comando = $db->prepare('UPDATE ' . PREFIXO . 'assets SET rules = ? WHERE id = ?');
$json    = (string) json_encode($regras);
$comando->bind_param('si', $json, $ativo['id']);
$comando->execute();

/** @return array<string, array<string, mixed>> Linha por chave primária (id ou a primeira coluna). */
function linhasDaTabela(mysqli $db, string $tabela): array
{
    $linhas = [];

    foreach ($db->query('SELECT * FROM `' . $tabela . '`')->fetch_all(MYSQLI_ASSOC) as $linha) {
        $linhas[(string) ($linha['id'] ?? reset($linha))] = $linha;
    }

    return $linhas;
}

$foto = ['tabelas' => [], 'opcoes' => [], 'regras' => []];

foreach ($db->query("SHOW TABLES LIKE '" . PREFIXO . "prometheus\\_%'")->fetch_all() as [$tabela]) {
    $foto['tabelas'][substr($tabela, \strlen(PREFIXO))] = linhasDaTabela($db, $tabela);
}

foreach (BASE as $componente) {
    $nome                        = $db->real_escape_string($componente);
    $foto['opcoes'][$componente] = json_decode((string) $db->query('SELECT params FROM ' . PREFIXO
        . "extensions WHERE type = 'component' AND element = '{$nome}'")->fetch_row()[0], true);
    $foto['regras'][$componente] = json_decode((string) $db->query('SELECT rules FROM ' . PREFIXO
        . "assets WHERE name = '{$nome}'")->fetch_row()[0], true);
}

file_put_contents($arquivo, json_encode($foto, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo 'Versão anterior: ', \count($foto['tabelas']), " tabelas do Prometheus fotografadas em {$arquivo}.\n";
