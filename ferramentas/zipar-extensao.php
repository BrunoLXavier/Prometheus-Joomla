<?php

// Script de linha de comando: declara funções e as executa no mesmo arquivo.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Uso: php ferramentas/zipar-extensao.php <pasta-da-extensao> <saida.zip>
 *
 * Compacta só o que o manifesto da extensão lista (o manifesto, o script e os arquivos e pastas de <files>,
 * <languages> e <media>). Saída 1 se a pasta não tiver manifesto ou se ele listar algo que não existe.
 * Entradas em ordem fixa, com data e permissões fixas, para o mesmo código dar o mesmo zip; a data é gravada
 * no fuso local do processo, então quem chama fixa TZ=UTC.
 */

declare(strict_types=1);

const SAIDA_FALTA = 1;
const SAIDA_USO   = 2;

/** 2026-01-01 00:00:00 UTC. */
const DATA_FIXA = 1767225600;

function falhar(string $mensagem, int $codigo): never
{
    fwrite(STDERR, 'ERRO: ' . $mensagem . PHP_EOL);
    exit($codigo);
}

/**
 * @return  array{0: string, 1: SimpleXMLElement}  Nome do arquivo do manifesto e o XML.
 */
function acharManifesto(string $pasta): array
{
    foreach (glob($pasta . '/*.xml') ?: [] as $arquivo) {
        $xml = @simplexml_load_file($arquivo);

        if ($xml !== false && $xml->getName() === 'extension') {
            return [basename($arquivo), $xml];
        }
    }

    falhar("'{$pasta}' não tem manifesto (XML com raiz <extension>).", SAIDA_FALTA);
}

/**
 * @return  string[]  Caminhos relativos à pasta da extensão.
 */
function listarDoManifesto(SimpleXMLElement $manifesto, string $nomeDoManifesto): array
{
    $caminhos = [$nomeDoManifesto];

    if (trim((string) $manifesto->scriptfile) !== '') {
        $caminhos[] = trim((string) $manifesto->scriptfile);
    }

    foreach ($manifesto->xpath('//files | //languages | //media') as $grupo) {
        $base = trim((string) $grupo['folder'], '/');

        foreach ($grupo->children() as $item) {
            $nome = trim((string) $item, '/');

            if ($nome !== '') {
                $caminhos[] = $base === '' ? $nome : $base . '/' . $nome;
            }
        }
    }

    return $caminhos;
}

/**
 * @param   string[]  $caminhos
 *
 * @return  string[]  Arquivos, com as pastas abertas, sem repetição e em ordem fixa.
 */
function expandir(string $pasta, array $caminhos): array
{
    $arquivos = [];

    foreach ($caminhos as $caminho) {
        $completo = $pasta . '/' . $caminho;

        if (is_file($completo)) {
            $arquivos[] = $caminho;
            continue;
        }

        if (!is_dir($completo)) {
            falhar("o manifesto de '{$pasta}' lista '{$caminho}', que não existe.", SAIDA_FALTA);
        }

        $iterador = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($completo, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterador as $arquivo) {
            if ($arquivo->isFile()) {
                $relativo   = substr($arquivo->getPathname(), \strlen($completo) + 1);
                $arquivos[] = $caminho . '/' . str_replace('\\', '/', $relativo);
            }
        }
    }

    $arquivos = array_values(array_unique($arquivos));
    sort($arquivos, SORT_STRING);

    return $arquivos;
}

/**
 * @param   string[]  $arquivos
 */
function zipar(string $pasta, array $arquivos, string $saida): void
{
    $zip = new ZipArchive();

    if ($zip->open($saida, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        falhar("não foi possível criar '{$saida}'.", SAIDA_USO);
    }

    foreach ($arquivos as $arquivo) {
        $zip->addFile($pasta . '/' . $arquivo, $arquivo);
        $zip->setCompressionName($arquivo, ZipArchive::CM_DEFLATE);
        $zip->setMtimeName($arquivo, DATA_FIXA);
        $zip->setExternalAttributesName($arquivo, ZipArchive::OPSYS_UNIX, 0100644 << 16);
    }

    if (!$zip->close()) {
        falhar("não foi possível gravar '{$saida}'.", SAIDA_USO);
    }
}

if ($argc !== 3) {
    falhar('uso: php ' . $argv[0] . ' <pasta-da-extensao> <saida.zip>', SAIDA_USO);
}

$pasta = rtrim($argv[1], '/');

if (!is_dir($pasta)) {
    falhar("'{$pasta}' não é uma pasta.", SAIDA_FALTA);
}

[$nome, $manifesto] = acharManifesto($pasta);
zipar($pasta, expandir($pasta, listarDoManifesto($manifesto, $nome)), $argv[2]);
