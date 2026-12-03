<?php

namespace Prometheus\Component\Termos\Administrator\Infraestrutura;

use Prometheus\Component\Termos\Administrator\Dominio\ConferenciaDeSinonimos;
use Prometheus\Component\Termos\Administrator\Extension\Pendencia;
use Prometheus\Component\Termos\Administrator\Dominio\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Pendências dos arquivos de idioma das extensões do Prometheus (RF-I18N-004): a chave do pt-BR sem texto em outro
 * idioma e o texto que usa um sinônimo proibido, contando a sobreposição nativa, que vence o arquivo. Traduz-se pela
 * sobreposição nativa do idioma e do cliente.
 */
final class PendenciasDosArquivos
{
    private const SOBREPOSICAO = 'index.php?option=com_languages&view=overrides&language_client=%s%d&filter_search=%s';

    /**
     * @var array<string, array<string, string>>
     */
    private array $sobreposicoes = [];

    public function __construct(
        private readonly ArquivosDeIdioma $arquivos,
        private readonly ConferenciaDeSinonimos $conferencia
    ) {
    }

    /**
     * @return  list<Pendencia>
     */
    public function todas(): array
    {
        $grupos = [];

        foreach ($this->arquivos->todos() as $arquivo) {
            $idioma                 = $arquivo['idioma'];
            $nome                   = str_replace('/' . $idioma . '/', '/*/', $arquivo['repositorio']);
            $grupos[$nome][$idioma] = $arquivo;
        }

        $pendencias = [];

        foreach ($grupos as $nome => $porIdioma) {
            $pendencias = array_merge($pendencias, $this->doGrupo($nome, $porIdioma));
        }

        return $pendencias;
    }

    /**
     * @param   string                                    $nome       Caminho no repositório, com * no idioma.
     * @param   array<string, array{caminho: string, cliente: int}>  $porIdioma  Os arquivos do grupo, por idioma.
     *
     * @return  list<Pendencia>
     */
    private function doGrupo(string $nome, array $porIdioma): array
    {
        $cliente    = reset($porIdioma)['cliente'];
        $textos     = [];
        $pendencias = [];

        foreach (array_keys(Idioma::TODOS) as $idioma) {
            $caminho         = $porIdioma[$idioma]['caminho'] ?? null;
            $arquivo         = $caminho === null ? [] : $this->arquivos->chaves($caminho);
            $textos[$idioma] = array_intersect_key($this->sobreposicoes($idioma, $cliente), $arquivo) + $arquivo;
        }

        foreach ($textos[Idioma::PT_BR] as $chave => $texto) {
            foreach (array_keys(Idioma::TODOS) as $idioma) {
                $link      = sprintf(self::SOBREPOSICAO, $idioma, $cliente, urlencode((string) $chave));
                $base      = new Pendencia(Pendencia::ARQUIVO, basename($nome), $texto !== '' ? $texto : $chave, $link);
                $pendencia = $this->pendencia($base, $idioma, (string) ($textos[$idioma][$chave] ?? ''));

                if ($pendencia !== null) {
                    $pendencias[] = $pendencia;
                }
            }
        }

        return $pendencias;
    }

    private function pendencia(Pendencia $base, string $idioma, string $texto): ?Pendencia
    {
        if (trim($texto) === '') {
            return $idioma === Idioma::PT_BR ? null : $base->em($idioma);
        }

        $achado = $this->conferencia->primeiroEm($texto, $idioma);

        return $achado === null ? null : $base->em($idioma, $achado->sinonimo, $achado->termo);
    }

    /**
     * @return  array<string, string>
     */
    private function sobreposicoes(string $idioma, int $cliente): array
    {
        return $this->sobreposicoes[$idioma . $cliente] ??= $this->arquivos->sobreposicoes($idioma, $cliente);
    }
}
