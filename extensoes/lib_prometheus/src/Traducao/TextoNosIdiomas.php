<?php

namespace Prometheus\Biblioteca\Traducao;

/**
 * Um texto que um cadastro grava nos três idiomas da interface (o rótulo de um valor de domínio, o nome de uma moeda),
 * como o com_prometheus_termos o lê para as Traduções pendentes (RF-I18N-004): o que é, os textos e onde se traduz.
 */
final class TextoNosIdiomas
{
    /**
     * Origens que os cadastros informam.
     */
    public const VALOR_DE_DOMINIO = 'valor';
    public const MOEDA            = 'moeda';

    /**
     * @param   string                 $origem  VALOR_DE_DOMINIO ou MOEDA.
     * @param   string                 $onde    O que o texto nomeia, para a tela (o código do domínio, o da moeda).
     * @param   array<string, string>  $textos  Idioma (pt-BR, en-US, es-ES) => texto gravado; vazio: falta.
     * @param   string                 $link    URL relativa da ficha onde se traduz.
     */
    public function __construct(
        public readonly string $origem,
        public readonly string $onde,
        public readonly array $textos,
        public readonly string $link
    ) {
    }

    public function texto(string $idioma): string
    {
        return trim($this->textos[$idioma] ?? '');
    }
}
