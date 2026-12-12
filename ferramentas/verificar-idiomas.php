<?php

// Script de linha de comando: declara funções e as executa no mesmo arquivo.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Uso: php ferramentas/verificar-idiomas.php
 * Para cada extensão de extensoes/ (AGENTS.md, seção 7; RI-30), falha (saída 1) com a lista quando:
 * - um arquivo .ini ou .sys.ini não existe nos três idiomas, ou os três não têm as mesmas chaves;
 * - uma chave usada em PHP ou XML da extensão não está nos arquivos dela nem no en-GB do Joomla 6.2.2;
 * - uma chave dos arquivos dela não é usada (as que o Joomla monta sozinho a partir da opção contam como usadas);
 * - Text::_() e afins recebem um literal (nem chave do padrão nem do en-GB do núcleo), ou tmpl com texto fora do PHP.
 * - um rótulo de campo ou de coluna não tem o resumo do ícone ⓘ (_DICA; ferramentas/dicas-dos-rotulos.php).
 * O en-GB do núcleo vem de vendor/joomla/joomla-cms (composer install).
 */

declare(strict_types=1);

require __DIR__ . '/dicas-dos-rotulos.php';

const IDIOMAS      = ['pt-BR', 'en-US', 'es-ES'];
// DATE_FORMAT_* são formatos de data do núcleo; PROMETHEUS_* é o <name> de um template, que vira chave sem prefixo.
const PADRAO_CHAVE = '/^(?:(?:COM|PLG|PKG|LIB|MOD|TPL|PROMETHEUS)_[A-Z0-9_]+|J[A-Z0-9_]+|DATE_FORMAT_[A-Z0-9_]+)$/';
const NUCLEO       = 'vendor/joomla/joomla-cms';

/** Sufixos que o Joomla junta à opção (FormController, AdminController, com_config, títulos do com_mails). */
const SUFIXOS_DO_JOOMLA = '/_(?:CONFIGURATION|SAVE_SUCCESS|SUBMIT_SAVE_SUCCESS|N_ITEMS_[A-Z_]+?'
    . '|MAIL_[A-Z0-9_]+_(?:TITLE|DESC))(?:_0|_1|_MORE)?$/';

/**
 * @return  list<string>  Arquivos da pasta com uma das extensões pedidas.
 */
function arquivos(string $pasta, string $padrao): array
{
    $lista    = [];
    $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS));

    foreach ($iterador as $arquivo) {
        if ($arquivo->isFile() && preg_match($padrao, $arquivo->getPathname())) {
            $lista[] = $arquivo->getPathname();
        }
    }

    sort($lista);

    return $lista;
}

/**
 * @return  array<string, true>
 */
function chavesDoIni(string $arquivo): array
{
    preg_match_all('/^\s*([A-Z0-9_.\-]+)\s*=/m', (string) file_get_contents($arquivo), $achados);

    return array_fill_keys($achados[1], true);
}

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
 * Agrupa os .ini da extensão por arquivo e idioma e confere que os três idiomas têm os mesmos arquivos e chaves.
 *
 * @param   list<string>  $erros  Recebe os problemas.
 *
 * @return  array<string, true>  Chaves da extensão.
 */
function chavesDaExtensao(string $pasta, array &$erros): array
{
    $porArquivo = [];

    foreach (arquivos($pasta, '/\.ini$/') as $arquivo) {
        // Agrupa pelo caminho na extensão sem a pasta do idioma: site e administração podem ter arquivos de mesmo nome.
        $idioma                     = basename(dirname($arquivo));
        $relativo                   = substr($arquivo, \strlen($pasta) + 1);
        $nome                       = str_replace(['/' . $idioma . '/', $idioma . '.'], ['/', ''], $relativo);
        $porArquivo[$nome][$idioma] = chavesDoIni($arquivo);
    }

    $todas = [];

    foreach ($porArquivo as $nome => $idiomas) {
        $uniao = array_merge(...array_values($idiomas));

        foreach (IDIOMAS as $idioma) {
            $faltam = array_diff_key($uniao, $idiomas[$idioma] ?? []);

            if (!isset($idiomas[$idioma])) {
                $erros[] = "falta o arquivo {$nome} em {$idioma}";
            } elseif ($faltam !== []) {
                $erros[] = "{$nome} ({$idioma}) sem: " . implode(', ', array_keys($faltam));
            }
        }

        $todas += $uniao;
    }

    return $todas;
}

/**
 * @return  list<mixed>  Tokens do arquivo, sem espaços nem comentários.
 */
function tokens(string $arquivo): array
{
    return array_values(array_filter(
        token_get_all((string) file_get_contents($arquivo)),
        fn ($t) => !\is_array($t) || !\in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)
    ));
}

/**
 * @param   list<string>  $erros  Recebe os textos literais passados a Text::.
 *
 * @return  list<string>  Textos em aspas do arquivo PHP.
 */
function textosDoPhp(string $arquivo, array &$erros): array
{
    $tokens = tokens($arquivo);
    $textos = [];

    foreach ($tokens as $i => $token) {
        if (!\is_array($token) || $token[0] !== T_CONSTANT_ENCAPSED_STRING) {
            continue;
        }

        $textos[] = $texto = stripcslashes(substr($token[1], 1, -1));
        $chave    = preg_match(PADRAO_CHAVE, $texto) === 1 || isset($GLOBALS['nucleo'][$texto]); // INFO, do núcleo

        if (ehChamadaDeTraducao(array_slice($tokens, max(0, $i - 4), 4)) && !$chave) {
            $erros[] = basename($arquivo) . ": texto literal em Text:: ({$token[1]})";
        }
    }

    return $textos;
}

/**
 * Junta o HTML da tela com um marcador no lugar de cada trecho PHP e tira as tags: o que sobra com letra é texto
 * escrito direto no HTML, fora da chave de idioma.
 *
 * @return  list<string>  Trechos de texto fora do PHP.
 */
function textosForaDoPhp(string $arquivo): array
{
    $html = '';

    foreach (token_get_all((string) file_get_contents($arquivo)) as $token) {
        // O trecho PHP vira um marcador sem letra, para não juntar dois textos nem partir uma tag.
        $html .= \is_array($token) && $token[0] === T_INLINE_HTML ? $token[1] : '0';
    }

    // Entidade HTML (&times;, &nbsp;, &#039;) não é texto de interface.
    $texto = preg_replace('/&(?:[a-z][a-z0-9]*|#[0-9]+|#x[0-9a-f]+);/i', ' ', strip_tags($html));
    preg_match_all('/[^\s]*\p{L}[^\n]*/u', (string) $texto, $achados);

    return array_map('trim', $achados[0]);
}

/**
 * @param   list<mixed>  $antes  Os quatro tokens antes do texto: Text, ::, método, (.
 */
function ehChamadaDeTraducao(array $antes): bool
{
    $nomes = array_map(fn ($t) => \is_array($t) ? $t[1] : $t, $antes);

    return \count($nomes) === 4
        && \in_array($nomes[0], ['Text', '\\Joomla\\CMS\\Language\\Text'], true)
        && $nomes[1] === '::'
        && \in_array($nomes[2], ['_', 'sprintf', 'plural', 'script', 'printf', 'alt'], true)
        && $nomes[3] === '(';
}

/**
 * @return  list<string>  Valores de atributos e textos do XML; o <name> do manifesto vira a chave em maiúsculas.
 */
function textosDoXml(string $arquivo): array
{
    $xml    = simplexml_load_file($arquivo);
    $textos = [];

    if ($xml === false) {
        return [];
    }

    foreach ($xml->xpath('//@* | //text()') ?: [] as $no) {
        $textos[] = trim((string) $no);
    }

    if ($xml->getName() === 'extension' && isset($xml->name)) {
        $textos[] = strtoupper(trim((string) $xml->name));
    }

    return $textos;
}

/**
 * Chaves montadas de uma usada: plural (_1, _MORE), rotina do agendador (_TITLE, _DESC), motivo (_ALERTA), ⓘ.
 * @param   array<string, true>  $usadas    Usadas no PHP e no XML.
 * @param   array<string, true>  $proprias  Dos arquivos da extensão.
 * @return  array<string, true>
 */
function chavesDerivadas(array $usadas, array $proprias): array
{
    foreach (array_keys($proprias) as $chave) {
        $base = preg_replace('/_(?:[0-9]+|MORE|TITULO|TITULO_VARIOS|EXPLICACAO|ALERTA|DICA)$/', '', $chave);
        $usadas[$chave] ??= isset($usadas[$base]) ? true : null;
    }

    foreach (array_keys(array_filter($usadas)) as $c) {
        $rotina = !isset($proprias[$c]) && isset($proprias[$c . '_TITLE'], $proprias[$c . '_DESC']);
        $usadas = $rotina ? [$c . '_TITLE' => true, $c . '_DESC' => true, $c => null] + $usadas : $usadas;
    }

    return array_filter($usadas);
}

/**
 * @param   array<string, true>  $nucleo  Chaves do en-GB do núcleo.
 *
 * @return  list<string>  Problemas da extensão.
 */
function verificarExtensao(string $pasta, array $nucleo): array
{
    $erros    = [];
    $proprias = chavesDaExtensao($pasta, $erros);
    $textos   = [];

    foreach (arquivos($pasta, '/\.php$/') as $arquivo) {
        array_push($textos, ...textosDoPhp($arquivo, $erros));
    }

    foreach (arquivos($pasta, '#/(tmpl|layouts)/.*\.php$#') as $arquivo) {
        foreach (textosForaDoPhp($arquivo) as $trecho) {
            $erros[] = basename($arquivo) . ": texto escrito fora do PHP ({$trecho})";
        }
    }

    foreach (arquivos($pasta, '/\.xml$/') as $arquivo) {
        array_push($textos, ...textosDoXml($arquivo));
    }

    // O com_menus mostra o preset do componente com a chave <OPÇÃO>_MENUS_PRESET_<NOME> (MenusHelper).
    foreach (arquivos($pasta, '#/presets/[^/]+\.xml$#') as $arquivo) {
        $textos[] = strtoupper(basename($pasta) . '_MENUS_PRESET_' . basename($arquivo, '.xml'));
    }

    $usadas = array_fill_keys(array_filter($textos, fn ($t) => preg_match(PADRAO_CHAVE, $t) === 1), true);
    $usadas = chavesDerivadas($usadas, $proprias);

    foreach (array_keys(array_diff_key($usadas, $proprias, $nucleo)) as $chave) {
        $erros[] = "chave usada sem entrada nos idiomas: {$chave}";
    }

    foreach (array_keys(array_diff_key($proprias, $usadas)) as $chave) {
        if (!preg_match(SUFIXOS_DO_JOOMLA, $chave)) {
            $erros[] = "chave sobrando: {$chave}";
        }
    }

    return array_merge($erros, verificarDicas($pasta, $proprias));
}

$raiz   = dirname(__DIR__);
$nucleo = chavesDoNucleo($raiz);
$falhou = false;

foreach (glob($raiz . '/extensoes/*', GLOB_ONLYDIR) ?: [] as $pasta) {
    $erros = verificarExtensao($pasta, $nucleo);

    foreach ($erros as $erro) {
        fwrite(STDERR, 'ERRO: ' . basename($pasta) . ': ' . $erro . PHP_EOL);
    }

    $falhou = $falhou || $erros !== [];
}

echo $falhou ? '' : 'Idiomas: chaves completas nos três idiomas, nenhuma sobrando e nenhum texto literal.' . PHP_EOL;
exit($falhou ? 1 : 0);
