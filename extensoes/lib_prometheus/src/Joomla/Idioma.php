<?php

namespace Prometheus\Biblioteca\Joomla;

use Joomla\CMS\Factory;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Textos da biblioteca (lib_prometheus.ini): o Joomla só carrega sozinho o idioma do componente da tela. Sem o idioma
 * atual (a CLI e o agendador falam o padrão do site, en-GB), o pt-BR, idioma de queda do Prometheus (RF-I18N-003):
 * o texto pode ficar gravado, como o motivo de uma auditoria.
 */
final class Idioma
{
    public static function carregar(): void
    {
        $idioma = Factory::getApplication()->getLanguage();
        $pasta  = JPATH_LIBRARIES . '/prometheus';

        if (!$idioma->load('lib_prometheus', $pasta)) {
            $idioma->load('lib_prometheus', $pasta, 'pt-BR');
        }
    }
}
