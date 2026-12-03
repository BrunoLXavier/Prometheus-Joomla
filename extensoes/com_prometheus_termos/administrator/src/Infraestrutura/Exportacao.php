<?php

namespace Prometheus\Component\Termos\Administrator\Infraestrutura;

use Prometheus\Component\Termos\Administrator\Aplicacao\Porta\Dicionario;
use Prometheus\Component\Termos\Administrator\Dominio\Idioma;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Exportação para virar PR (RF-I18N-005): um zip com os arquivos no caminho do repositório. O dicionario.json leva os
 * termos ativos no formato do arquivo versionado (os do arquivo na ordem dele, depois os criados na tela pelo código);
 * cada .ini do Prometheus com sobreposição nativa sai com o texto da sobreposição no lugar do texto do arquivo.
 */
final class Exportacao
{
    public const DICIONARIO = 'docs/termos/dicionario.json';

    public function __construct(
        private readonly Dicionario $dicionario,
        private readonly ArquivosDeIdioma $arquivos
    ) {
    }

    /**
     * @return  array<string, string>  Caminho no repositório => conteúdo; só o pedido e só o que mudou.
     */
    public function arquivos(bool $comDicionario, bool $comSobreposicoes): array
    {
        $saida = $comDicionario ? [self::DICIONARIO => $this->dicionarioJson()] : [];

        foreach ($comSobreposicoes ? $this->arquivos->todos() : [] as $arquivo) {
            $sobre = $this->arquivos->sobreposicoes($arquivo['idioma'], $arquivo['cliente']);
            $atual = (string) file_get_contents($arquivo['caminho']);
            $novo  = self::comSobreposicoes($atual, $sobre);

            if ($novo !== $atual) {
                $saida[$arquivo['repositorio']] = $novo;
            }
        }

        return $saida;
    }

    /**
     * @param   array<string, string>  $arquivos  Caminho => conteúdo.
     *
     * @return  string  Caminho do zip temporário, que quem chama apaga depois de entregar.
     */
    public static function zip(array $arquivos): string
    {
        $caminho = (string) tempnam(sys_get_temp_dir(), 'prometheus-termos-');
        $zip     = new \ZipArchive();

        if ($zip->open($caminho, \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('zip');
        }

        foreach ($arquivos as $nome => $conteudo) {
            $zip->addFromString($nome, $conteudo);
        }

        $zip->close();

        return $caminho;
    }

    private function dicionarioJson(): string
    {
        $termos    = $this->dicionario->ativos();
        $doArquivo = array_filter(
            $termos,
            fn (TermoDoDicionario $t) => ($t->detalhes['origem'] ?? '') === DicionarioJoomla::ORIGEM_ARQUIVO
        );
        $daTela    = array_diff_key($termos, $doArquivo);
        uasort($daTela, fn (TermoDoDicionario $a, TermoDoDicionario $b) => strcmp($a->codigo, $b->codigo));

        $lista = array_map([self::class, 'noFormatoDoArquivo'], array_values($doArquivo + $daTela));
        $opcoes = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
        $json   = json_encode($lista, $opcoes);

        // O arquivo versionado recua com dois espaços; o PHP, com quatro.
        return preg_replace_callback('/^(?: {4})+/m', fn (array $m) => substr($m[0], \strlen($m[0]) / 2), $json) . "\n";
    }

    /**
     * @return  array<string, mixed>
     */
    private static function noFormatoDoArquivo(TermoDoDicionario $t): array
    {
        $termos = [];

        foreach (array_keys(Idioma::TODOS) as $idioma) {
            $termos[$idioma] = trim($t->termos[$idioma] ?? '');
        }

        return [
            'codigo'             => $t->codigo,
            'termo'              => $termos,
            'sinonimosProibidos' => $t->sinonimos->todos(),
            'definicao'          => $t->definicao(),
            'nomeNoCodigo'       => $t->detalhes['nome_no_codigo'] ?? '',
            'fonte'              => $t->detalhes['fonte'] ?? '',
        ];
    }

    /**
     * Troca, linha a linha, o texto de cada chave sobreposta; o resto do arquivo (comentários, ordem) fica.
     *
     * @param   array<string, string>  $sobreposicoes  Chave => texto.
     */
    private static function comSobreposicoes(string $conteudo, array $sobreposicoes): string
    {
        if ($sobreposicoes === []) {
            return $conteudo;
        }

        return (string) preg_replace_callback(
            '/^([A-Z][A-Z0-9_]*)="(?:[^"\\\\]|\\\\.)*"[ \t]*$/m',
            fn (array $m) => isset($sobreposicoes[$m[1]])
                ? $m[1] . '="' . addcslashes($sobreposicoes[$m[1]], '"') . '"'
                : $m[0],
            $conteudo
        );
    }
}
