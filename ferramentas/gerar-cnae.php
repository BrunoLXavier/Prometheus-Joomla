<?php

// Script de linha de comando: declara funções e as executa no mesmo arquivo.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Uso: php ferramentas/gerar-cnae.php <arquivo> <url> [data do download, AAAA-MM-DD]
 *
 * Gera a semente das subclasses da CNAE 2.3 do com_prometheus_empresas (C06, RF-ORG-007; manual, seção 7.4.1) a
 * partir do arquivo oficial da CONCLA/IBGE, "CNAE 2.3 - Subclasses - Estrutura detalhada", em XLSX ou CSV (baixado à
 * parte, em https://concla.ibge.gov.br/classificacoes/download-concla.html). Grava
 * extensoes/com_prometheus_empresas/administrator/semente/cnae.json com a URL e a data no cabeçalho, as divisões (2
 * dígitos => seção) e as subclasses (7 dígitos => descrição oficial, em português).
 *
 * Lê cada linha da planilha pela primeira e pela última célula preenchidas: a primeira é o código (seção "A" a "U",
 * divisão "01", grupo, classe ou subclasse "0111-3/01") e a última, a descrição. Grupos e classes ficam de fora. Falha
 * (saída 1) sem subclasse nenhuma, ou com divisão antes de qualquer seção.
 *
 * A planilha da CONCLA baixada em 04/12/2026 termina na classe 99.00-8, sem a linha da subclasse 9900-8/00, que a API
 * de dados do IBGE traz: ela entra por COMPLEMENTOS, com a fonte registrada no cnae.json, só se a planilha não a tiver.
 */

declare(strict_types=1);

const DESTINO = 'extensoes/com_prometheus_empresas/administrator/semente/cnae.json';

/** Subclasse que falta na planilha => descrição oficial (em caixa normal, como as demais) e a fonte. */
const COMPLEMENTOS = [
    '9900800' => [
        'Organismos internacionais e outras instituições extraterritoriais',
        'https://servicodados.ibge.gov.br/api/v2/cnae/subclasses/9900800 (consultada em 2026-12-04)',
    ],
];

/**
 * @return  list<list<string>>  As linhas da planilha, cada uma com as células preenchidas, na ordem.
 */
function linhas(string $arquivo): array
{
    $linhas = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)) === 'xlsx' ? linhasDoXlsx($arquivo)
        : linhasDoCsv($arquivo);

    return array_values(array_filter(array_map(
        fn (array $celulas) => array_values(array_filter(array_map('trim', $celulas), fn ($c) => $c !== '')),
        $linhas
    )));
}

/**
 * @return  list<list<string>>
 */
function linhasDoCsv(string $arquivo): array
{
    $texto = (string) file_get_contents($arquivo);
    $texto = mb_check_encoding($texto, 'UTF-8') ? $texto : mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1');
    $texto = preg_replace('/^\xEF\xBB\xBF/', '', $texto);
    $separador = substr_count($texto, ';') >= substr_count($texto, ',') ? ';' : ',';
    $linhas    = [];

    foreach (preg_split('/\r\n|\n|\r/', $texto) ?: [] as $linha) {
        $linhas[] = str_getcsv($linha, $separador, '"', '');
    }

    return $linhas;
}

/**
 * A primeira planilha do XLSX, com os textos compartilhados.
 *
 * @return  list<list<string>>
 */
function linhasDoXlsx(string $arquivo): array
{
    $zip = new ZipArchive();

    if ($zip->open($arquivo) !== true) {
        throw new RuntimeException('não abriu o XLSX: ' . $arquivo);
    }

    $textos = textosCompartilhados((string) $zip->getFromName('xl/sharedStrings.xml'));
    $folha  = simplexml_load_string((string) $zip->getFromName('xl/worksheets/sheet1.xml'), options: LIBXML_NONET);
    $zip->close();

    if ($folha === false) {
        throw new RuntimeException('XLSX sem a primeira planilha: ' . $arquivo);
    }

    $linhas = [];

    foreach ($folha->sheetData->row as $linha) {
        $celulas = [];

        foreach ($linha->c as $celula) {
            $celulas[] = match ((string) $celula['t']) {
                's'         => $textos[(int) $celula->v] ?? '',
                'inlineStr' => textoDoNo($celula->is),
                default     => (string) $celula->v,
            };
        }

        $linhas[] = $celulas;
    }

    return $linhas;
}

/**
 * @return  list<string>
 */
function textosCompartilhados(string $xml): array
{
    $textos = $xml === '' ? false : simplexml_load_string($xml, options: LIBXML_NONET);

    if ($textos === false) {
        return [];
    }

    $lista = [];

    foreach ($textos->si as $item) {
        $lista[] = textoDoNo($item);
    }

    return $lista;
}

/**
 * O texto de um nó de texto do XLSX, simples (<t>) ou com formatação (<r><t>).
 */
function textoDoNo(SimpleXMLElement $no): string
{
    $partes = $no->xpath('.//*[local-name()="t"]') ?: [];

    return implode('', array_map('strval', $partes));
}

/**
 * @param   list<list<string>>  $linhas  As linhas da planilha.
 *
 * @return  array{divisoes: array<string, string>, subclasses: array<int|string, string>,
 *                 complementos: array<int|string, string>}  Código sem zero à esquerda vira chave inteira no PHP; o
 *                 JSON a grava como texto do mesmo jeito.
 */
function estrutura(array $linhas): array
{
    $secao      = null;
    $divisoes   = [];
    $subclasses = [];

    foreach ($linhas as $celulas) {
        $codigo    = $celulas[0];
        $descricao = count($celulas) > 1 ? $celulas[count($celulas) - 1] : '';

        if (preg_match('/^(?:SE[ÇC][ÃA]O\s*:?\s*)?([A-U])$/iu', $codigo, $partes)) {
            $secao = strtoupper($partes[1]);
        } elseif (preg_match('/^\d{2}$/', $codigo)) {
            $divisoes[$codigo] = $secao ?? throw new RuntimeException('divisão antes de qualquer seção: ' . $codigo);
        } elseif (preg_match('/^(\d{4})-?(\d)\/?(\d{2})$/', $codigo, $partes) && $descricao !== '') {
            $subclasses[$partes[1] . $partes[2] . $partes[3]] = $descricao;
        }
    }

    if ($subclasses === []) {
        throw new RuntimeException('nenhuma subclasse no arquivo: confira se é a estrutura detalhada das subclasses');
    }

    $complementos = [];

    foreach (COMPLEMENTOS as $codigo => [$descricao, $fonte]) {
        if (!isset($subclasses[$codigo])) {
            $subclasses[$codigo]   = $descricao;
            $complementos[$codigo] = $fonte;
        }
    }

    ksort($divisoes, SORT_STRING);
    ksort($subclasses, SORT_STRING);

    return ['divisoes' => $divisoes, 'subclasses' => $subclasses, 'complementos' => $complementos];
}

$arquivo = $argv[1] ?? '';
$url     = $argv[2] ?? '';
$data    = $argv[3] ?? date('Y-m-d');

if (!is_file($arquivo) || !preg_match('#^https://#', $url) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
    fwrite(STDERR, "Uso: php ferramentas/gerar-cnae.php <arquivo XLSX ou CSV> <URL https> [AAAA-MM-DD]\n");
    exit(2);
}

try {
    $estrutura = estrutura(linhas($arquivo));
} catch (RuntimeException $e) {
    fwrite(STDERR, 'gerar-cnae: ' . $e->getMessage() . "\n");
    exit(1);
}

$semente = [
    'descricao' => 'Subclasses da CNAE 2.3 (C06, RF-ORG-007), gerada por ferramentas/gerar-cnae.php a partir do '
        . 'arquivo oficial da CONCLA/IBGE. Não edite à mão: gere de novo.',
    'fonte'     => $url,
    'baixado'   => $data,
] + $estrutura;
$destino = dirname(__DIR__) . '/' . DESTINO;

file_put_contents($destino, json_encode($semente, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    | JSON_THROW_ON_ERROR) . "\n");
printf(
    "%s: %d divisões, %d subclasses.\n",
    DESTINO,
    count($estrutura['divisoes']),
    count($estrutura['subclasses'])
);
