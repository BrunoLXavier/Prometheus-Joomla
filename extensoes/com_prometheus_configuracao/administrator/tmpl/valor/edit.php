<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Layout\LayoutHelper;

/** @var \Prometheus\Component\Configuracao\Administrator\View\Valor\HtmlView $this */

echo LayoutHelper::render(
    'ficha',
    ['view' => $this, 'ficha' => 'valor'],
    JPATH_ADMINISTRATOR . '/components/com_prometheus_configuracao/layouts'
);
