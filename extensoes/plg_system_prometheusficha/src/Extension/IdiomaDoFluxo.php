<?php

namespace Prometheus\Plugin\System\Ficha\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As telas do com_workflow traduzem os títulos do fluxo, dos estágios e das transições sem carregar o idioma da
 * extensão dona; os nossos ficam no .sys.ini do componente.
 */
final class IdiomaDoFluxo
{
    private const PREFIXO = 'com_prometheus_';

    public static function carregar(CMSApplicationInterface $app): void
    {
        if (!$app->isClient('administrator') || $app->getInput()->getCmd('option') !== 'com_workflow') {
            return;
        }

        $opcao = explode('.', $app->getInput()->getCmd('extension', ''))[0];

        if (preg_match('/^' . self::PREFIXO . '[a-z0-9_]+$/', $opcao)) {
            $app->getLanguage()->load($opcao . '.sys', JPATH_ADMINISTRATOR . '/components/' . $opcao);
        }
    }
}
