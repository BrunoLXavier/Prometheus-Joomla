<?php

/**
 * Funções do ferramentas/verificar-idiomas.php para o ícone ⓘ (ADR 0016): todo rótulo de campo e de coluna próprio da
 * extensão tem a chave do resumo, com o sufixo _DICA, e o cabeçalho de coluna ou o campo de leitura mostra o ícone.
 * Rótulo de campo: o label de um <field> dos formulários (forms/). Rótulo de coluna ou de leitura: a chave passada a
 * searchtools.sort ou a Dica::coluna() e Dica::html() nas telas (tmpl/ e layouts/).
 */

declare(strict_types=1);

const SUFIXO_DA_DICA = '_DICA';

/** Cabeçalho de coluna ou rótulo de leitura que escreve o texto direto, sem o ícone. */
const ROTULO_SEM_ICONE = '#<(?:th\b[^>]*scope="col"|dt\b)[^>]*>\s*<\?php echo Text::_\(\'([A-Z0-9_]+)\'\)#';

/**
 * @param   array<string, true>  $proprias  Chaves dos arquivos de idioma da extensão.
 *
 * @return  list<string>  Problemas da extensão.
 */
function verificarDicas(string $pasta, array $proprias): array
{
    $rotulos = [];
    $erros   = [];

    foreach (arquivos($pasta, '#/forms/[^/]+\.xml$#') as $arquivo) {
        $xml = simplexml_load_file($arquivo);

        $labels = $xml === false ? [] : ($xml->xpath('//field[@label and not(@type="hidden")]/@label') ?: []);

        foreach ($labels as $label) {
            $rotulos[(string) $label] = basename($arquivo);
        }
    }

    foreach (arquivos($pasta, '#/(tmpl|layouts)/.*\.php$#') as $arquivo) {
        $conteudo = (string) file_get_contents($arquivo);
        preg_match_all('/(?:\'searchtools\.sort\',|Dica::(?:coluna|html)\()\s*\'([A-Z0-9_]+)\'/', $conteudo, $achados);
        $rotulos += array_fill_keys($achados[1], basename($arquivo));
        preg_match_all(ROTULO_SEM_ICONE, $conteudo, $semIcone);

        foreach ($semIcone[1] as $chave) {
            $erros[] = basename($arquivo) . ": rótulo de coluna ou de leitura sem o ícone ⓘ (use Dica): {$chave}";
        }
    }

    foreach ($rotulos as $chave => $onde) {
        if (isset($proprias[$chave]) && !isset($proprias[$chave . SUFIXO_DA_DICA])) {
            $erros[] = "{$onde}: rótulo sem o resumo do ícone ⓘ: falta {$chave}" . SUFIXO_DA_DICA;
        }
    }

    return $erros;
}
