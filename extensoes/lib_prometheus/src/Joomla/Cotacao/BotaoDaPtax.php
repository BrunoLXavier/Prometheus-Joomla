<?php

namespace Prometheus\Biblioteca\Joomla\Cotacao;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O botão "Buscar na PTAX" (RD-16) e o que o script dele precisa da página: o endereço do com_ajax, o token, o
 * componente do formulário (para a ACL do servidor) e os textos. O script (lib_prometheus.ptax) escolhe os campos de
 * moeda, data e cotação pelo contêiner do botão.
 */
final class BotaoDaPtax
{
    private const TEXTOS = [
        'LIB_PROMETHEUS_PTAX_ENCONTRADA',
        'LIB_PROMETHEUS_PTAX_ERRO_REDE',
        'LIB_PROMETHEUS_PTAX_ERRO_SEM_MOEDA',
        'LIB_PROMETHEUS_PTAX_BUSCANDO',
    ];

    public static function html(): string
    {
        $app = Factory::getApplication();

        if (!$app instanceof CMSWebApplicationInterface) {
            return '';
        }

        $ativos = $app->getDocument()->getWebAssetManager();
        $ativos->getRegistry()->addExtensionRegistryFile('lib_prometheus');
        $ativos->useScript('lib_prometheus.ptax');

        foreach (self::TEXTOS as $chave) {
            Text::script($chave);
        }

        $atributos = [
            'data-prometheus-ptax'       => '',
            'data-prometheus-ptax-url'   => 'index.php?option=com_ajax&group=system&plugin=prometheusficha'
                . '&format=json&tarefa=' . BuscaDaPtax::TAREFA,
            'data-prometheus-ptax-token' => Session::getFormToken(),
            'data-prometheus-ptax-opcao' => $app->getInput()->getCmd('option', ''),
        ];
        $texto     = '';

        foreach ($atributos as $nome => $valor) {
            $texto .= ' ' . $nome . ($valor === '' ? '' : '="' . htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') . '"');
        }

        return '<button type="button" class="btn btn-secondary"' . $texto . '>'
            . Text::_('LIB_PROMETHEUS_PTAX_BOTAO') . '</button>';
    }
}
