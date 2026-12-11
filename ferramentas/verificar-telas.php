<?php

// Script de linha de comando: declara funções e as executa no mesmo arquivo.
// phpcs:disable PSR1.Files.SideEffects

/**
 * Uso: php ferramentas/verificar-telas.php <ref-base>
 *
 * Padrão de telas (RI-48, RQ-MAN-09). Em todo arquivo de tmpl/ e layouts/ de extensoes/, falha (saída 1) em:
 * - atributo style=, cor literal (#rgb, #rrggbb, rgb(), hsl()) ou controle de formulário escrito à mão
 *   (select, textarea, input que não seja hidden): campo vem do formulário do Joomla (renderField);
 * - classe fora das que o Atum, o Bootstrap e as telas da administração do Joomla 6.2.2 usam
 *   (lidas de vendor/joomla/joomla-cms); classe montada em PHP não é conferida;
 * - código de requisito ou da documentação (RN-, RF-, RI-, RD-, C01, D-1, E-1, M0 a M5, ADR) ou referência ao
 *   planejamento (entrega, rodada ou decisão com número, nos três idiomas) no texto da tela (ADR 0016): nos layouts,
 *   no HTML e nos textos entre aspas, não nos comentários; nos .ini e .sys.ini, só no valor, depois do "=".
 * Linha listada em ferramentas/excecoes-de-telas.txt, com o comentário do motivo logo acima, não falha. A lista só
 * diminui: falha se tiver entrada que a <ref-base> não tem ou se uma entrada não corresponder mais a nenhuma linha.
 */

declare(strict_types=1);

const NUCLEO    = 'vendor/joomla/joomla-cms';
const EXCECOES  = 'ferramentas/excecoes-de-telas.txt';
const SEPARADOR = ' :: ';

/** Onde estão as classes do padrão, dentro do pacote do Joomla. */
const FONTES_CSS   = ['media/templates/administrator/atum/css', 'media/system/css', 'media/vendor/bootstrap/css'];
const FONTES_TELAS = [
    'administrator/components'     => '#/tmpl/.*\.php$#',
    'administrator/templates/atum' => '/\.php$/',
    'layouts/joomla'               => '/\.php$/',
];

/** Código da documentação e entrega, rodada ou decisão numerada (os três idiomas): nunca na tela (ADR 0016). */
const CODIGO_DA_DOCUMENTACAO = [
    '/\\b(?:RN|RF|RI|RD)-|\\bC\\d\\d\\b|\\b[DE]-\\d|\\bM[0-5]\\b|\\bADRs?\\b/',
    '/\\b(?:entrega|entregas|rodada|delivery|release|ronda|round|decis(?:ão|ion|ión))\\s+\\d/iu',
];

const HEXADECIMAL = '#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})\b';

const PROIBIDOS = [
    'atributo style='      => '/\bstyle\s*=/i',
    // Cor só no valor de uma propriedade CSS (depois de ":"); href="#add" e data-bs-target="#cafe" não são cor.
    'cor literal'          => '/:\s*(?:[^;{}"\'<>]*\s)?' . HEXADECIMAL . '|\b(?:rgba?|hsla?)\(/i',
    'controle feito à mão' => '/<(?:select|textarea)\b|<input\b(?![^>]*type\s*=\s*["\']hidden["\'])/i',
];

/**
 * @return  list<string>
 */
function arquivos(string $pasta, string $padrao): array
{
    if (!is_dir($pasta)) {
        return [];
    }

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
 * @return  list<string>  Classes do atributo class, sem os trechos PHP.
 */
function classesDaLinha(string $linha): array
{
    preg_match_all('/\bclass\s*=\s*"([^"]*)"/i', $linha, $achados);
    $classes = [];

    foreach ($achados[1] as $valor) {
        $semPhp  = preg_replace('/<\?(?:php|=).*?\?>/s', ' ', $valor);
        $classes = array_merge($classes, preg_split('/\s+/', trim((string) $semPhp), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    return $classes;
}

/**
 * @return  array<string, true>  Classes do padrão: seletores do CSS e atributos class das telas do núcleo.
 */
function classesDoPadrao(string $raiz): array
{
    $nucleo = $raiz . '/' . NUCLEO;

    if (!is_dir($nucleo)) {
        fwrite(STDERR, 'ERRO: falta ' . NUCLEO . '; rode composer install.' . PHP_EOL);
        exit(2);
    }

    $classes = [];

    foreach (FONTES_CSS as $pasta) {
        foreach (arquivos($nucleo . '/' . $pasta, '/(?<!\.min|-rtl|_rtl)\.css$/') as $arquivo) {
            $css = preg_replace(['#/\*.*?\*/#s', '/url\([^)]*\)/'], '', (string) file_get_contents($arquivo));
            preg_match_all('/\.(-?[_a-zA-Z][_a-zA-Z0-9-]*)/', (string) $css, $achados);
            $classes += array_fill_keys($achados[1], true);
        }
    }

    foreach (FONTES_TELAS as $pasta => $padrao) {
        foreach (arquivos($nucleo . '/' . $pasta, $padrao) as $arquivo) {
            $classes += array_fill_keys(classesDaLinha((string) file_get_contents($arquivo)), true);
        }
    }

    return $classes;
}

/**
 * @return  list<string>  Entradas da lista de exceções (sem comentários nem linhas vazias).
 */
function entradas(string $conteudo): array
{
    $linhas = array_map('trim', explode("\n", $conteudo));

    return array_values(array_filter($linhas, fn ($l) => $l !== '' && !str_starts_with($l, '#')));
}

/**
 * @param   array<string, true>  $padrao    Classes permitidas.
 * @param   array<string, bool>  $excecoes  Entradas da lista; true até corresponder a uma linha, aí false.
 *
 * @return  list<string>  Problemas do arquivo.
 */
function verificarArquivo(string $relativo, string $conteudo, array $padrao, array &$excecoes): array
{
    $erros = [];

    foreach (explode("\n", $conteudo) as $indice => $linha) {
        $problemas = [];

        foreach (PROIBIDOS as $descricao => $regex) {
            if (preg_match($regex, $linha)) {
                $problemas[] = $descricao;
            }
        }

        foreach (classesDaLinha($linha) as $classe) {
            if (!isset($padrao[$classe])) {
                $problemas[] = "classe fora do padrão ({$classe})";
            }
        }

        $chave = $relativo . SEPARADOR . trim($linha);

        if ($problemas !== [] && isset($excecoes[$chave])) {
            $excecoes[$chave] = false;
        } elseif ($problemas !== []) {
            $erros[] = $relativo . ':' . ($indice + 1) . ': ' . implode('; ', $problemas);
        }
    }

    return $erros;
}

/**
 * @return  array<int, string>  Por linha (a partir de 1), o texto que a tela mostra: num arquivo PHP, o HTML e os
 *                              textos entre aspas, sem os comentários; num .ini, a linha sem os comentários.
 */
function textosDaTela(string $arquivo, string $conteudo): array
{
    if (str_ends_with($arquivo, '.ini')) {
        $linhas  = explode("\n", $conteudo);
        $valores = array_map(
            fn ($l) => str_starts_with(ltrim($l), ';') || !str_contains($l, '=') ? '' : explode('=', $l, 2)[1],
            $linhas
        );

        return array_combine(range(1, \count($linhas)), $valores);
    }

    $textos = [];

    foreach (token_get_all($conteudo) as $token) {
        if (\is_array($token) && \in_array($token[0], [T_INLINE_HTML, T_CONSTANT_ENCAPSED_STRING], true)) {
            $textos[$token[2]] = ($textos[$token[2]] ?? '') . ' ' . $token[1];
        }
    }

    return $textos;
}

function temCodigoDaDocumentacao(string $texto): bool
{
    foreach (CODIGO_DA_DOCUMENTACAO as $expressao) {
        if (preg_match($expressao, $texto)) {
            return true;
        }
    }

    return false;
}

/**
 * @param   array<string, bool>  $excecoes  Entradas da lista; true até corresponder a uma linha, aí false.
 *
 * @return  list<string>  Linhas com código da documentação no texto da tela.
 */
function verificarCodigos(string $relativo, string $conteudo, array &$excecoes): array
{
    $erros  = [];
    $linhas = explode("\n", $conteudo);

    foreach (textosDaTela($relativo, $conteudo) as $numero => $texto) {
        $chave = $relativo . SEPARADOR . trim($linhas[$numero - 1] ?? '');

        if (!temCodigoDaDocumentacao($texto)) {
            continue;
        } elseif (isset($excecoes[$chave])) {
            $excecoes[$chave] = false;
        } else {
            $erros[] = $relativo . ':' . $numero . ': código da documentação no texto da tela';
        }
    }

    return $erros;
}

/**
 * @param   list<string>  $lista  Entradas atuais da lista.
 *
 * @return  list<string>  Entradas que não estão na lista da base: a lista só diminui.
 */
function verificarCrescimento(string $raiz, string $base, array $lista): array
{
    $comando = 'git -C ' . escapeshellarg($raiz) . ' show ' . escapeshellarg($base . ':' . EXCECOES) . ' 2>/dev/null';
    $naBase  = entradas((string) shell_exec($comando));
    $erros   = [];

    foreach (array_diff($lista, $naBase) as $nova) {
        $erros[] = "exceção nova em relação a {$base} (a lista só diminui): {$nova}";
    }

    return $erros;
}

/**
 * @return  list<string>  Entradas sem o comentário "# <motivo>; aprovada por <nome>" na linha logo acima.
 */
function verificarMotivos(string $conteudo): array
{
    $erros    = [];
    $anterior = '';

    foreach (array_map('trim', explode("\n", $conteudo)) as $linha) {
        if ($linha !== '' && !str_starts_with($linha, '#') && !preg_match('/^#.+aprovad[ao] por \S/iu', $anterior)) {
            $erros[] = 'exceção sem o comentário "# <motivo>; aprovada por <nome>" na linha acima: ' . $linha;
        }

        $anterior = $linha;
    }

    return $erros;
}

if ($argc !== 2) {
    fwrite(STDERR, 'Uso: php ' . $argv[0] . ' <ref-base>' . PHP_EOL);
    exit(2);
}

$raiz     = dirname(__DIR__);
$padrao   = classesDoPadrao($raiz);
$conteudo = is_file($raiz . '/' . EXCECOES) ? (string) file_get_contents($raiz . '/' . EXCECOES) : '';
$lista    = entradas($conteudo);
$excecoes = array_fill_keys($lista, true);
$erros    = array_merge(verificarCrescimento($raiz, $argv[1], $lista), verificarMotivos($conteudo));

foreach (arquivos($raiz . '/extensoes', '#/(tmpl|layouts)/.*\.php$#') as $arquivo) {
    $relativo = substr($arquivo, strlen($raiz) + 1);
    array_push($erros, ...verificarArquivo($relativo, (string) file_get_contents($arquivo), $padrao, $excecoes));
}

foreach (arquivos($raiz . '/extensoes', '#(?:/(?:tmpl|layouts)/.*\.php|\.ini)$#') as $arquivo) {
    $relativo = substr($arquivo, strlen($raiz) + 1);
    array_push($erros, ...verificarCodigos($relativo, (string) file_get_contents($arquivo), $excecoes));
}

foreach (array_keys(array_filter($excecoes)) as $sobra) {
    $erros[] = 'exceção que não corresponde mais a nenhuma linha (tire da lista): ' . $sobra;
}

if ($erros !== []) {
    fwrite(STDERR, 'ERRO: ' . implode(PHP_EOL . 'ERRO: ', $erros) . PHP_EOL);
    exit(1);
}

echo 'Telas: nenhum estilo, cor, controle, classe fora do padrão ou código da documentação; exceções registradas: ',
    \count($lista), PHP_EOL;
