<?php

// Script de linha de comando: declara funções e as executa no mesmo arquivo.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Uso: php ferramentas/verificar-linhas.php
 *
 * Falha (saída 1) se algum arquivo PHP de extensoes/, de ferramentas/, de testes/ ou o deptrac.php passar de 300 linhas
 * (AGENTS.md, seção 7; RQ-MAN-02). Função, complexidade e parâmetros ficam com o PHPMD (phpmd.xml).
 */

declare(strict_types=1);

const LIMITE_DE_LINHAS = 300;
const PASTAS           = ['extensoes', 'ferramentas', 'testes'];
const ARQUIVOS_DA_RAIZ = ['deptrac.php'];

/**
 * @return  list<string>  Arquivos PHP das pastas verificadas, em ordem.
 */
function arquivosPhp(string $raiz): array
{
    $arquivos = array_map(fn ($nome) => $raiz . '/' . $nome, ARQUIVOS_DA_RAIZ);

    foreach (PASTAS as $pasta) {
        $iterador = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($raiz . '/' . $pasta, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterador as $arquivo) {
            if ($arquivo->isFile() && $arquivo->getExtension() === 'php') {
                $arquivos[] = $arquivo->getPathname();
            }
        }
    }

    sort($arquivos);

    return $arquivos;
}

function contarLinhas(string $arquivo): int
{
    $conteudo = (string) file_get_contents($arquivo);

    return substr_count($conteudo, "\n") + (str_ends_with($conteudo, "\n") || $conteudo === '' ? 0 : 1);
}

$raiz    = dirname(__DIR__);
$excesso = [];

foreach (arquivosPhp($raiz) as $arquivo) {
    $linhas = contarLinhas($arquivo);

    if ($linhas > LIMITE_DE_LINHAS) {
        $excesso[] = sprintf('%s: %d linhas', substr($arquivo, strlen($raiz) + 1), $linhas);
    }
}

if ($excesso !== []) {
    fwrite(STDERR, 'ERRO: arquivo PHP acima de ' . LIMITE_DE_LINHAS . ' linhas:' . PHP_EOL);
    fwrite(STDERR, implode(PHP_EOL, $excesso) . PHP_EOL);
    exit(1);
}

echo 'Linhas: nenhum arquivo PHP acima de ' . LIMITE_DE_LINHAS . ' linhas.' . PHP_EOL;
