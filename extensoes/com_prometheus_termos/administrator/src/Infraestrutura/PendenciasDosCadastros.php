<?php

namespace Prometheus\Component\Termos\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Traducao\TextoNosIdiomas;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Termos\Administrator\Dominio\ConferenciaDeSinonimos;
use Prometheus\Component\Termos\Administrator\Extension\Pendencia;
use Prometheus\Component\Termos\Administrator\Dominio\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Pendências dos textos gravados nos cadastros (RF-I18N-004): o rótulo do valor de domínio e o nome da moeda, pelo
 * serviço do com_prometheus_configuracao, e os modelos de e-mail nativos (com_mails) das extensões do Prometheus. Cada
 * uma leva à ficha onde se traduz.
 */
final class PendenciasDosCadastros
{
    private const CONFIGURACAO = 'com_prometheus_configuracao';

    private const MODELO = 'index.php?option=com_mails&task=template.edit&template_id=%s&language=%s';

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly ConferenciaDeSinonimos $conferencia
    ) {
    }

    /**
     * @return  list<Pendencia>
     */
    public function todas(): array
    {
        $pendencias = [];

        foreach ($this->textosDaConfiguracao() as $texto) {
            $origem     = $texto->origem === TextoNosIdiomas::MOEDA ? Pendencia::MOEDA : Pendencia::VALOR;
            $base       = new Pendencia($origem, $texto->onde, $texto->texto(Idioma::PT_BR), $texto->link);
            $pendencias = array_merge($pendencias, $this->nosIdiomas($base, $texto->textos, true));
        }

        foreach ($this->modelosDeEmail() as $modelo => $textos) {
            $base       = new Pendencia(Pendencia::EMAIL, $modelo, $textos[Idioma::PT_BR] ?? $modelo, '');
            $pendencias = array_merge($pendencias, $this->doModelo($base, $textos));
        }

        return $pendencias;
    }

    /**
     * @param   Pendencia              $base   A pendência sem idioma.
     * @param   array<string, string>  $textos Idioma => texto.
     * @param   bool                   $falta  Se texto vazio fora do pt-BR é tradução faltando.
     *
     * @return  list<Pendencia>
     */
    private function nosIdiomas(Pendencia $base, array $textos, bool $falta): array
    {
        $pendencias = [];

        foreach (array_keys(Idioma::TODOS) as $idioma) {
            $texto = trim($textos[$idioma] ?? '');

            if ($texto === '' && $falta && $idioma !== Idioma::PT_BR) {
                $pendencias[] = $base->em($idioma);
                continue;
            }

            $achado = $texto === '' ? null : $this->conferencia->primeiroEm($texto, $idioma);

            if ($achado !== null) {
                $pendencias[] = $base->em($idioma, $achado->sinonimo, $achado->termo);
            }
        }

        return $pendencias;
    }

    /**
     * O modelo personalizado em pt-BR e sem personalização noutro idioma está sem tradução; o texto que não é
     * personalizado vem das chaves dos arquivos de idioma, que PendenciasDosArquivos já confere.
     *
     * @param   array<string, string>  $textos  Idioma => assunto e corpo personalizados.
     *
     * @return  list<Pendencia>
     */
    private function doModelo(Pendencia $base, array $textos): array
    {
        $pendencias = [];

        foreach ($this->nosIdiomas($base, $textos, isset($textos[Idioma::PT_BR])) as $pendencia) {
            $link         = sprintf(self::MODELO, urlencode($base->onde), $pendencia->idioma);
            $pendencias[] = (new Pendencia($base->origem, $base->onde, $base->texto, $link))
                ->em($pendencia->idioma, $pendencia->sinonimo, $pendencia->termo);
        }

        return $pendencias;
    }

    /**
     * @return  list<TextoNosIdiomas>  Vazio se a Configuração está desligada.
     */
    private function textosDaConfiguracao(): array
    {
        $servico = Factory::getApplication()->bootComponent(self::CONFIGURACAO);

        return $servico instanceof ConfiguracaoService ? $servico->textosNosIdiomas() : [];
    }

    /**
     * @return  array<string, array<string, string>>  Modelo => idioma => assunto e corpo personalizados.
     */
    private function modelosDeEmail(): array
    {
        $db       = $this->db;
        $idiomas  = array_keys(Idioma::TODOS);
        $linhas   = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['template_id', 'language', 'subject', 'body']))
                ->from($db->quoteName('#__mail_templates'))
                ->where($db->quoteName('extension') . ' LIKE ' . $db->quote('%prometheus%'))
                ->whereIn($db->quoteName('language'), $idiomas, ParameterType::STRING)
                ->order($db->quoteName(['template_id', 'language']))
        )->loadAssocList();
        $modelos = [];

        foreach ($linhas as $linha) {
            $texto = $linha['subject'] . "\n" . $linha['body'];

            $modelos[(string) $linha['template_id']][(string) $linha['language']] = $texto;
        }

        return $modelos;
    }
}
