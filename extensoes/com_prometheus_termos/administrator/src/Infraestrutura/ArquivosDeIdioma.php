<?php

namespace Prometheus\Component\Termos\Administrator\Infraestrutura;

use Joomla\CMS\Language\LanguageHelper;
use Prometheus\Component\Termos\Administrator\Dominio\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os arquivos de idioma (.ini) instalados das extensões do Prometheus, com o caminho de cada um no repositório, e as
 * sobreposições nativas (Sistema › Idiomas › Sobreposições), que vencem o arquivo (RF-I18N-005). Só leitura.
 */
final class ArquivosDeIdioma
{
    /**
     * Onde o Joomla instala os .ini de cada tipo de extensão (a partir da raiz do site) => pasta no repositório;
     * %1$s é a pasta instalada e %2$s o grupo do plugin. O cliente é 1 (administração) ou 0 (site), como as
     * sobreposições os separam.
     */
    private const ONDE = [
        ['administrator/components/com_prometheus_*', 1, 'extensoes/%1$s/administrator'],
        ['components/com_prometheus_*', 0, 'extensoes/%1$s/site'],
        ['administrator/modules/mod_prometheus_*', 1, 'extensoes/%1$s'],
        ['modules/mod_prometheus_*', 0, 'extensoes/%1$s'],
        ['plugins/*/prometheus*', 1, 'extensoes/plg_%2$s_%1$s'],
        ['libraries/prometheus', 1, 'extensoes/lib_%1$s'],
    ];

    /**
     * @return  list<array{caminho: string, repositorio: string, idioma: string, cliente: int}>  Em ordem fixa.
     */
    public function todos(): array
    {
        $arquivos = [];

        foreach (self::ONDE as [$padrao, $cliente, $destino]) {
            foreach (glob(JPATH_SITE . '/' . $padrao, GLOB_ONLYDIR) ?: [] as $pasta) {
                $repositorio = sprintf($destino, basename($pasta), basename(\dirname($pasta)));
                $arquivos    = array_merge($arquivos, $this->daPasta($pasta . '/language', $repositorio, $cliente));
            }
        }

        foreach (array_keys(Idioma::TODOS) as $idioma) {
            $pacote = JPATH_ADMINISTRATOR . '/language/' . $idioma . '/pkg_prometheus.sys.ini';

            if (is_file($pacote)) {
                $arquivos[] = self::arquivo($pacote, 'extensoes/pkg_prometheus/language', $idioma, 1);
            }
        }

        return $arquivos;
    }

    /**
     * @return  array<string, string>  Chave => texto do arquivo.
     */
    public function chaves(string $caminho): array
    {
        return array_map('strval', LanguageHelper::parseIniFile($caminho));
    }

    /**
     * @return  array<string, string>  Chave => texto das sobreposições do idioma no cliente.
     */
    public function sobreposicoes(string $idioma, int $cliente): array
    {
        $raiz    = $cliente === 1 ? JPATH_ADMINISTRATOR : JPATH_SITE;
        $caminho = $raiz . '/language/overrides/' . $idioma . '.override.ini';

        return is_file($caminho) ? $this->chaves($caminho) : [];
    }

    /**
     * @return  list<array{caminho: string, repositorio: string, idioma: string, cliente: int}>
     */
    private function daPasta(string $pasta, string $repositorio, int $cliente): array
    {
        $arquivos = [];

        foreach (array_keys(Idioma::TODOS) as $idioma) {
            foreach (glob($pasta . '/' . $idioma . '/*.ini') ?: [] as $caminho) {
                $arquivos[] = self::arquivo($caminho, $repositorio . '/language', $idioma, $cliente);
            }
        }

        return $arquivos;
    }

    /**
     * @return  array{caminho: string, repositorio: string, idioma: string, cliente: int}
     */
    private static function arquivo(string $caminho, string $pasta, string $idioma, int $cliente): array
    {
        return [
            'caminho'     => $caminho,
            'repositorio' => $pasta . '/' . $idioma . '/' . basename($caminho),
            'idioma'      => $idioma,
            'cliente'     => $cliente,
        ];
    }
}
