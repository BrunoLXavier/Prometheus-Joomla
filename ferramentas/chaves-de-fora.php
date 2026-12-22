<?php

/**
 * Funções do ferramentas/verificar-idiomas.php para as chaves que a extensão usa sem tê-las nos próprios arquivos: as
 * do en-GB do núcleo e as da biblioteca (lib_prometheus), que toda extensão pode usar, e as do núcleo que nenhuma
 * extensão do Prometheus usa.
 */

declare(strict_types=1);

const NUCLEO = 'vendor/joomla/joomla-cms';

/** Chave do núcleo recusada e a da biblioteca no lugar dela (ADR 0022: o pt-BR oficial traduz JNO como "Nunca"). */
const CHAVES_RECUSADAS = ['JYES' => 'LIB_PROMETHEUS_SIM', 'JNO' => 'LIB_PROMETHEUS_NAO'];

/**
 * @return  array<string, true>  Chaves do en-GB do núcleo (site e administração).
 */
function chavesDoNucleo(string $raiz): array
{
    $pastas = [$raiz . '/' . NUCLEO . '/language/en-GB', $raiz . '/' . NUCLEO . '/administrator/language/en-GB'];
    $chaves = [];

    foreach ($pastas as $pasta) {
        if (!is_dir($pasta)) {
            fwrite(STDERR, 'ERRO: falta ' . NUCLEO . '; rode composer install.' . PHP_EOL);
            exit(2);
        }

        foreach (arquivos($pasta, '/\.ini$/') as $arquivo) {
            $chaves += chavesDoIni($arquivo);
        }
    }

    return $chaves;
}

/**
 * @return  array<string, true>  Chaves dos arquivos de idioma da biblioteca.
 */
function chavesDaBiblioteca(string $raiz): array
{
    $chaves = [];

    foreach (arquivos($raiz . '/extensoes/lib_prometheus/language', '/\.ini$/') as $arquivo) {
        $chaves += chavesDoIni($arquivo);
    }

    return $chaves;
}

/**
 * @param   array<string, true>  $usadas  Chaves usadas no PHP e no XML da extensão.
 *
 * @return  list<string>  Uma linha por chave do núcleo recusada.
 */
function chavesRecusadas(array $usadas): array
{
    $erros = [];

    foreach (array_intersect_key(CHAVES_RECUSADAS, $usadas) as $chave => $daBiblioteca) {
        $erros[] = "chave do núcleo recusada: {$chave} (use {$daBiblioteca})";
    }

    return $erros;
}
