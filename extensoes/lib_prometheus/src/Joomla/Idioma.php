<?php

namespace Prometheus\Biblioteca\Joomla;

use Joomla\CMS\Factory;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Textos da biblioteca (lib_prometheus.ini): o Joomla só carrega sozinho o idioma do componente da tela.
 */
final class Idioma
{
    public static function carregar(): void
    {
        Factory::getApplication()->getLanguage()->load('lib_prometheus', JPATH_LIBRARIES . '/prometheus');
    }
}
